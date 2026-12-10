<?php
namespace App\Observers;

use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrder;

class PurchaseOrderItemObserver
{
    public function saving(PurchaseOrderItem $item): void
    {
        $item->line_total = $item->qty * $item->unit_cost;
    }

    public function saved(PurchaseOrderItem $item): void
    {
        $this->updateTotal($item->purchase_order_id);
    }

    public function deleted(PurchaseOrderItem $item): void
    {
        $this->updateTotal($item->purchase_order_id);
    }

    private function updateTotal($poId)
    {
        if ($poId) {
            $total = PurchaseOrderItem::where('purchase_order_id', $poId)->sum('line_total');
            PurchaseOrder::where('id', $poId)->update(['total_amount' => $total]);
        }
    }
}