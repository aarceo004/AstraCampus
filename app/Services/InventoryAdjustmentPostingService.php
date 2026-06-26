<?php

namespace App\Services;

use App\Models\InventoryAdjustment;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryAdjustmentPostingService
{
    public function __construct(
        private readonly TransactionNumberService $transactionNumberService,
        private readonly StockService $stockService,
    ) {
    }

    public function post(array $data): InventoryAdjustment
    {
        return DB::transaction(function () use ($data) {
            $adjustmentDate = Carbon::parse($data['adjustment_date']);
            $userId = $data['user_id'] ?? null;
            $adjustmentType = $data['adjustment_type'];

            $adjustment = InventoryAdjustment::create([
                'adjustment_no' => $this->transactionNumberService->nextAdjustmentNo($adjustmentDate),
                'adjustment_date' => $adjustmentDate->toDateString(),
                'adjustment_type' => $adjustmentType,
                'remarks' => $data['remarks'] ?? null,
                'status' => InventoryAdjustment::STATUS_POSTED,
                'created_by' => $userId,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            foreach ($data['items'] as $index => $item) {
                $product = Product::findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];

                if ($adjustmentType === InventoryAdjustment::TYPE_OUT) {
                    $currentStock = (float) $this->stockService->currentStock($product);

                    if ($currentStock < $quantity) {
                        throw new RuntimeException(
                            "items.{$index}.quantity|Insufficient stock for {$product->product_code}. Available: "
                            .number_format($currentStock, 3)
                        );
                    }
                }

                $adjustment->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                ]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'transaction_type' => $adjustmentType === InventoryAdjustment::TYPE_IN
                        ? InventoryMovement::TYPE_ADJUSTMENT_IN
                        : InventoryMovement::TYPE_ADJUSTMENT_OUT,
                    'reference_no' => $adjustment->adjustment_no,
                    'reference_id' => $adjustment->id,
                    'quantity_in' => $adjustmentType === InventoryAdjustment::TYPE_IN ? $quantity : 0,
                    'quantity_out' => $adjustmentType === InventoryAdjustment::TYPE_OUT ? $quantity : 0,
                    'unit_cost' => $unitCost,
                    'transaction_date' => $adjustmentDate,
                    'remarks' => $data['remarks'] ?? null,
                    'created_by' => $userId,
                ]);
            }

            return $adjustment;
        });
    }
}
