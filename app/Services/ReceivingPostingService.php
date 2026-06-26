<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ReceivingHeader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReceivingPostingService
{
    public function __construct(
        private readonly TransactionNumberService $transactionNumberService,
        private readonly ProductCostService $productCostService,
    ) {
    }

    public function post(array $data): ReceivingHeader
    {
        return DB::transaction(function () use ($data) {
            $receivingDate = Carbon::parse($data['receiving_date']);
            $userId = $data['user_id'] ?? null;

            $receiving = ReceivingHeader::create([
                'receiving_no' => $this->transactionNumberService->nextReceivingNo($receivingDate),
                'receiving_date' => $receivingDate->toDateString(),
                'supplier_name' => $data['supplier_name'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => ReceivingHeader::STATUS_POSTED,
                'created_by' => $userId,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];

                $receiving->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($quantity * $unitCost, 2),
                ]);

                $this->productCostService->createReceivingCost($product, $quantity, $unitCost, [
                    'effective_date' => $receivingDate->toDateString(),
                    'remarks' => 'Receiving '.$receiving->receiving_no,
                    'created_by' => $userId,
                ]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'transaction_type' => InventoryMovement::TYPE_RECEIVING,
                    'reference_no' => $receiving->receiving_no,
                    'reference_id' => $receiving->id,
                    'quantity_in' => $quantity,
                    'quantity_out' => 0,
                    'unit_cost' => $unitCost,
                    'transaction_date' => $receivingDate,
                    'remarks' => $data['remarks'] ?? null,
                    'created_by' => $userId,
                ]);
            }

            return $receiving;
        });
    }
}
