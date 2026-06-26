<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesPostingService
{
    public function __construct(
        private readonly TransactionNumberService $transactionNumberService,
        private readonly StockService $stockService,
    ) {
    }

    public function post(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $transactionDate = Carbon::parse($data['transaction_date'] ?? now());
            $userId = $data['user_id'];
            $items = $data['items'];
            $productIds = collect($items)->pluck('product_id')->unique()->values();
            $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($productIds as $productId) {
                $product = $products->get($productId);
                $requestedQuantity = collect($items)
                    ->where('product_id', $productId)
                    ->sum(fn ($item) => (float) $item['quantity']);
                $currentStock = (float) $this->stockService->currentStock($product);

                if ($currentStock < $requestedQuantity) {
                    throw new RuntimeException(
                        "items|Insufficient stock for {$product->product_code}. Available: "
                        .number_format($currentStock, 3)
                    );
                }
            }

            $grossAmount = collect($items)->sum(function ($item) use ($products) {
                $product = $products->get($item['product_id']);

                return round(((float) $item['quantity']) * ((float) $product->selling_price), 2);
            });
            $discountType = $data['discount_type'] ?? Sale::DISCOUNT_NONE;
            $discountValue = (float) ($data['discount_value'] ?? 0);
            if ($discountType === Sale::DISCOUNT_PERCENT && $discountValue > 100) {
                throw new RuntimeException('discount_value|Percent discount must not exceed 100%.');
            }
            if ($discountType === Sale::DISCOUNT_AMOUNT && $discountValue > $grossAmount) {
                throw new RuntimeException('discount_value|Discount amount must not exceed gross sales.');
            }
            $discountAmount = $this->discountAmount($grossAmount, $discountType, $discountValue);
            $totalAmount = round($grossAmount - $discountAmount, 2);
            $amountPaid = (float) $data['amount_paid'];

            if ($amountPaid < $totalAmount) {
                throw new RuntimeException('amount_paid|Amount paid must be greater than or equal to the total amount.');
            }

            $sale = Sale::create([
                'transaction_no' => $this->transactionNumberService->nextSalesNo($transactionDate),
                'transaction_date' => $transactionDate,
                'gross_amount' => round($grossAmount, 2),
                'discount_type' => $discountType,
                'discount_value' => round($discountValue, 2),
                'discount_amount' => $discountAmount,
                'total_amount' => round($totalAmount, 2),
                'amount_paid' => $amountPaid,
                'change_amount' => round($amountPaid - $totalAmount, 2),
                'cashier_id' => $userId,
                'status' => Sale::STATUS_POSTED,
            ]);

            $remainingDiscount = $discountAmount;
            $lastIndex = count($items) - 1;

            foreach ($items as $index => $item) {
                $product = $products->get($item['product_id']);
                $quantity = (float) $item['quantity'];
                $sellingPrice = (float) $product->selling_price;
                $unitCost = (float) $product->current_cost;
                $grossLineAmount = round($quantity * $sellingPrice, 2);
                $lineDiscount = $index === $lastIndex
                    ? $remainingDiscount
                    : round($grossAmount > 0 ? ($grossLineAmount / $grossAmount) * $discountAmount : 0, 2);
                $remainingDiscount = round($remainingDiscount - $lineDiscount, 2);
                $salesAmount = round($grossLineAmount - $lineDiscount, 2);
                $costAmount = round($quantity * $unitCost, 2);

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'selling_price' => $sellingPrice,
                    'unit_cost' => $unitCost,
                    'sales_amount' => $salesAmount,
                    'cost_amount' => $costAmount,
                    'profit_amount' => round($salesAmount - $costAmount, 2),
                ]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'transaction_type' => InventoryMovement::TYPE_SALES,
                    'reference_no' => $sale->transaction_no,
                    'reference_id' => $sale->id,
                    'quantity_in' => 0,
                    'quantity_out' => $quantity,
                    'unit_cost' => $unitCost,
                    'transaction_date' => $transactionDate,
                    'remarks' => 'POS sale',
                    'created_by' => $userId,
                ]);
            }

            return $sale;
        });
    }

    private function discountAmount(float $grossAmount, string $discountType, float $discountValue): float
    {
        if ($discountType === Sale::DISCOUNT_PERCENT) {
            return round(min(max($discountValue, 0), 100) / 100 * $grossAmount, 2);
        }

        if ($discountType === Sale::DISCOUNT_AMOUNT) {
            return round(min(max($discountValue, 0), $grossAmount), 2);
        }

        return 0;
    }
}
