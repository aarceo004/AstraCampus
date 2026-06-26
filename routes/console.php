<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('inventory:seed-beginning {--min=10} {--max=100} {--date=} {--include-inactive} {--force}', function () {
    $min = max(1, (int) $this->option('min'));
    $max = max($min, (int) $this->option('max'));
    $date = $this->option('date') ?: now()->toDateString();
    $adminId = User::query()->where('role', User::ROLE_ADMIN)->value('id');

    $products = Product::query()
        ->when(! $this->option('include-inactive'), fn ($query) => $query->where('status', Product::STATUS_ACTIVE))
        ->orderBy('product_code')
        ->get();

    if ($products->isEmpty()) {
        $this->warn('No products found.');

        return self::SUCCESS;
    }

    $created = 0;
    $skipped = 0;

    foreach ($products as $index => $product) {
        $hasBeginning = InventoryMovement::query()
            ->where('product_id', $product->id)
            ->where('transaction_type', InventoryMovement::TYPE_BEGINNING)
            ->exists();

        if ($hasBeginning && ! $this->option('force')) {
            $skipped++;
            continue;
        }

        $cost = (float) $product->current_cost > 0
            ? $product->current_cost
            : fake()->randomFloat(2, 5, 100);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-SEED-'.now()->format('Ymd').'-'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
            'reference_id' => null,
            'quantity_in' => fake()->numberBetween($min, $max),
            'quantity_out' => 0,
            'unit_cost' => $cost,
            'transaction_date' => $date,
            'remarks' => 'Random beginning inventory seed',
            'created_by' => $adminId,
        ]);

        $created++;
    }

    $this->info("Created {$created} beginning inventory movement(s).");
    $this->line("Skipped {$skipped} product(s) with existing beginning inventory.");
})->purpose('Create random beginning inventory movements for products');
