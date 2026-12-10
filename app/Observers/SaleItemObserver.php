<?php

namespace App\Observers;

use App\Models\SaleItem;
use App\Models\Sale;

class SaleItemObserver
{
    public function saving(SaleItem $item): void
    {
        $item->line_total = $item->qty * $item->unit_price;
    }

    public function saved(SaleItem $item): void
    {
        $sale = Sale::find($item->sale_id);
        if ($sale) $sale->recalculateTotals();
    }

    public function deleted(SaleItem $item): void
    {
        $sale = Sale::find($item->sale_id);
        if ($sale) $sale->recalculateTotals();
    }
}