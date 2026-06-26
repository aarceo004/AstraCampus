<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\InventoryAdjustment;
use App\Models\ReceivingHeader;
use App\Models\Sale;
use Illuminate\Support\Carbon;

class TransactionNumberService
{
    public function __construct(private SettingsService $settingsService)
    {
    }

    public function nextBeginningInventoryNo(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = $this->prefix('prefix_beginning').'-'.$date->format('Ymd').'-';

        $lastReference = InventoryMovement::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('reference_no')
            ->value('reference_no');

        $nextSequence = 1;

        if ($lastReference) {
            $nextSequence = ((int) substr($lastReference, -6)) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 6, '0', STR_PAD_LEFT);
    }

    public function nextReceivingNo(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = $this->prefix('prefix_receiving').'-'.$date->format('Ymd').'-';

        $lastReference = ReceivingHeader::query()
            ->where('receiving_no', 'like', $prefix.'%')
            ->orderByDesc('receiving_no')
            ->value('receiving_no');

        $nextSequence = 1;

        if ($lastReference) {
            $nextSequence = ((int) substr($lastReference, -6)) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 6, '0', STR_PAD_LEFT);
    }

    public function nextAdjustmentNo(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = $this->prefix('prefix_adjustment').'-'.$date->format('Ymd').'-';

        $lastReference = InventoryAdjustment::query()
            ->where('adjustment_no', 'like', $prefix.'%')
            ->orderByDesc('adjustment_no')
            ->value('adjustment_no');

        $nextSequence = 1;

        if ($lastReference) {
            $nextSequence = ((int) substr($lastReference, -6)) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 6, '0', STR_PAD_LEFT);
    }

    public function nextSalesNo(?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = $this->prefix('prefix_sales').'-'.$date->format('Ymd').'-';

        $lastReference = Sale::query()
            ->where('transaction_no', 'like', $prefix.'%')
            ->orderByDesc('transaction_no')
            ->value('transaction_no');

        $nextSequence = 1;

        if ($lastReference) {
            $nextSequence = ((int) substr($lastReference, -6)) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 6, '0', STR_PAD_LEFT);
    }

    private function prefix(string $key): string
    {
        return strtoupper(trim($this->settingsService->get($key)));
    }
}
