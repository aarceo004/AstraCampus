<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\ReceivingHeader;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReceivingCancellationService
{
    public function cancel(ReceivingHeader $receiving, array $data): ReceivingHeader
    {
        return DB::transaction(function () use ($receiving, $data) {
            $receiving->load('details');

            if ($receiving->status !== ReceivingHeader::STATUS_POSTED) {
                throw new RuntimeException('Only posted receiving transactions can be cancelled.');
            }

            $userId = $data['user_id'] ?? null;
            $reason = $data['cancellation_reason'];

            $receiving->update([
                'status' => ReceivingHeader::STATUS_CANCELLED,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            foreach ($receiving->details as $detail) {
                InventoryMovement::create([
                    'product_id' => $detail->product_id,
                    'transaction_type' => InventoryMovement::TYPE_RECEIVING_CANCEL,
                    'reference_no' => $receiving->receiving_no,
                    'reference_id' => $receiving->id,
                    'quantity_in' => 0,
                    'quantity_out' => $detail->quantity,
                    'unit_cost' => $detail->unit_cost,
                    'transaction_date' => now(),
                    'remarks' => $reason,
                    'created_by' => $userId,
                ]);
            }

            return $receiving;
        });
    }
}
