<?php

namespace App\Observers;

use App\Models\SalesOrderItem;
use App\Models\SalesOrder;

class SalesOrderItemObserver
{
    // 1. Hitung line_total otomatis sebelum disimpan
    public function saving(SalesOrderItem $item): void
    {
        $item->line_total = $item->qty * $item->unit_price;
    }

    // 2. Setelah disimpan (Create/Update), hitung ulang Grand Total SO
    public function saved(SalesOrderItem $item): void
    {
        $this->updateGrandTotal($item->sales_order_id);
    }

    // 3. Jika item dihapus, hitung ulang Grand Total SO
    public function deleted(SalesOrderItem $item): void
    {
        $this->updateGrandTotal($item->sales_order_id);
    }

    // Fungsi bantuan untuk menjumlahkan semua item
    private function updateGrandTotal($soId)
    {
        if ($soId) {
            $total = SalesOrderItem::where('sales_order_id', $soId)->sum('line_total');
            SalesOrder::where('id', $soId)->update(['grand_total' => $total]);
        }
    }
}