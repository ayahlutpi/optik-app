<?php
namespace App\Observers;

use App\Models\PurchaseItem;
use App\Models\Purchase;

class PurchaseItemObserver
{
    public function saving(PurchaseItem $item): void
    {
        $item->total_cost = $item->qty * $item->unit_cost;
    }

    public function saved(PurchaseItem $item): void
    {
        $this->updateTotal($item->purchase_id);
    }

    public function deleted(PurchaseItem $item): void
    {
        $this->updateTotal($item->purchase_id);
    }

    private function updateTotal($purchaseId)
    {
        if ($purchaseId) {
            $total = PurchaseItem::where('purchase_id', $purchaseId)->sum('total_cost');
            Purchase::where('id', $purchaseId)->update(['total_amount' => $total]);
        }
    }
}