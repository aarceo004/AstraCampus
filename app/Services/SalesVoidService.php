<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesVoidService
{
    public function void(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale->load('items');

            if ($sale->status !== Sale::STATUS_POSTED) {
                throw new RuntimeException('Only posted sales transactions can be voided.');
            }

            $userId = $data['user_id'] ?? null;
            $reason = $data['void_reason'];

            $sale->update([
                'status' => Sale::STATUS_VOIDED,
                'voided_by' => $userId,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            foreach ($sale->items as $item) {
                InventoryMovement::create([
                    'product_id' => $item->product_id,
                    'transaction_type' => InventoryMovement::TYPE_SALES_VOID,
                    'reference_no' => $sale->transaction_no,
                    'reference_id' => $sale->id,
                    'quantity_in' => $item->quantity,
                    'quantity_out' => 0,
                    'unit_cost' => $item->unit_cost,
                    'transaction_date' => now(),
                    'remarks' => $reason,
                    'created_by' => $userId,
                ]);
            }

            return $sale;
        });
    }
}
