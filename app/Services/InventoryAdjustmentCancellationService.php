<?php

namespace App\Services;

use App\Models\InventoryAdjustment;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryAdjustmentCancellationService
{
    public function cancel(InventoryAdjustment $adjustment, array $data): InventoryAdjustment
    {
        return DB::transaction(function () use ($adjustment, $data) {
            $adjustment->load('details');

            if ($adjustment->status !== InventoryAdjustment::STATUS_POSTED) {
                throw new RuntimeException('Only posted inventory adjustments can be cancelled.');
            }

            $userId = $data['user_id'] ?? null;
            $reason = $data['cancellation_reason'];

            $adjustment->update([
                'status' => InventoryAdjustment::STATUS_CANCELLED,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            foreach ($adjustment->details as $detail) {
                InventoryMovement::create([
                    'product_id' => $detail->product_id,
                    'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_CANCEL,
                    'reference_no' => $adjustment->adjustment_no,
                    'reference_id' => $adjustment->id,
                    'quantity_in' => $adjustment->adjustment_type === InventoryAdjustment::TYPE_OUT ? $detail->quantity : 0,
                    'quantity_out' => $adjustment->adjustment_type === InventoryAdjustment::TYPE_IN ? $detail->quantity : 0,
                    'unit_cost' => $detail->unit_cost,
                    'transaction_date' => now(),
                    'remarks' => $reason,
                    'created_by' => $userId,
                ]);
            }

            return $adjustment;
        });
    }
}
