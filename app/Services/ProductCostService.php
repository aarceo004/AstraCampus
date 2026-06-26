<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCost;
use Illuminate\Support\Facades\DB;

class ProductCostService
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly StockService $stockService,
    ) {
    }

    public function createCost(Product $product, array $data): ProductCost
    {
        return DB::transaction(function () use ($product, $data) {
            $cost = $product->costs()->create($data);

            $product->update([
                'current_cost' => $data['cost'],
                'updated_by' => $data['created_by'] ?? null,
            ]);

            return $cost;
        });
    }

    public function createReceivingCost(Product $product, float $receivedQuantity, float $receivedUnitCost, array $data): ProductCost
    {
        $cost = $this->receivingCost($product, $receivedQuantity, $receivedUnitCost);

        return $this->createCost($product, array_replace($data, [
            'cost' => $cost,
        ]));
    }

    private function receivingCost(Product $product, float $receivedQuantity, float $receivedUnitCost): float
    {
        if ($this->settingsService->costingMethod() !== SettingsService::COSTING_AVERAGE) {
            return round($receivedUnitCost, 2);
        }

        $currentStock = (float) $this->stockService->currentStock($product);
        $currentCost = (float) $product->current_cost;
        $newStock = $currentStock + $receivedQuantity;

        if ($currentStock <= 0 || $newStock <= 0) {
            return round($receivedUnitCost, 2);
        }

        return round((($currentStock * $currentCost) + ($receivedQuantity * $receivedUnitCost)) / $newStock, 2);
    }
}
