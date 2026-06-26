<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BeginningInventoryPostingService
{
    public function __construct(
        private readonly TransactionNumberService $transactionNumberService,
    ) {
    }

    public function post(Product $product, array $data): InventoryMovement
    {
        return DB::transaction(function () use ($product, $data) {
            $transactionDate = Carbon::parse($data['transaction_date']);

            return InventoryMovement::create([
                'product_id' => $product->id,
                'transaction_type' => InventoryMovement::TYPE_BEGINNING,
                'reference_no' => $this->transactionNumberService->nextBeginningInventoryNo($transactionDate),
                'reference_id' => null,
                'quantity_in' => $data['quantity'],
                'quantity_out' => 0,
                'unit_cost' => $data['unit_cost'],
                'transaction_date' => $transactionDate,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);
        });
    }
}
