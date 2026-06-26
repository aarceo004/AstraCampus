<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class StockService
{
    public function currentStock(Product $product): string
    {
        $totals = InventoryMovement::query()
            ->where('product_id', $product->id)
            ->selectRaw('COALESCE(SUM(quantity_in), 0) as total_in, COALESCE(SUM(quantity_out), 0) as total_out')
            ->first();

        return number_format(((float) $totals->total_in) - ((float) $totals->total_out), 3, '.', '');
    }

    public function stockBalances(array $filters = []): Collection
    {
        return $this->stockBalancesQuery($filters)->get();
    }

    public function stockBalancesQuery(array $filters = [])
    {
        $movementTotals = InventoryMovement::query()
            ->select('product_id')
            ->selectRaw('COALESCE(SUM(quantity_in), 0) as total_in')
            ->selectRaw('COALESCE(SUM(quantity_out), 0) as total_out')
            ->groupBy('product_id');

        return Product::query()
            ->with('category:id,category_code,category_name')
            ->leftJoinSub($movementTotals, 'movement_totals', function ($join) {
                $join->on('products.id', '=', 'movement_totals.product_id');
            })
            ->when(($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('products.product_code', 'like', "%{$search}%")
                        ->orWhere('products.barcode', 'like', "%{$search}%")
                        ->orWhere('products.product_name', 'like', "%{$search}%");
                });
            })
            ->when(($filters['category_id'] ?? '') !== '', fn ($query) => $query->where('products.category_id', $filters['category_id']))
            ->when(($filters['status'] ?? '') !== '', fn ($query) => $query->where('products.status', $filters['status']))
            ->select('products.*')
            ->selectRaw('COALESCE(movement_totals.total_in, 0) as total_in')
            ->selectRaw('COALESCE(movement_totals.total_out, 0) as total_out')
            ->selectRaw('(COALESCE(movement_totals.total_in, 0) - COALESCE(movement_totals.total_out, 0)) as current_stock')
            ->orderBy('products.product_code');
    }

    public function stockBalanceSummary(array $filters = []): array
    {
        $summary = DB::query()
            ->fromSub($this->stockBalancesQuery($filters), 'stock_balances')
            ->selectRaw('COALESCE(SUM(current_stock), 0) as total_stock')
            ->selectRaw('COALESCE(SUM(current_stock * current_cost), 0) as total_value')
            ->first();

        return [
            'total_stock' => round((float) $summary->total_stock, 3),
            'total_value' => round((float) $summary->total_value, 2),
        ];
    }
}
