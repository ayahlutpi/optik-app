<?php

namespace App\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Resources\SalesOrderResource;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrder extends EditRecord
{
    protected static string $resource = SalesOrderResource::class;

    // Fungsi ini berjalan SETELAH form dan semua barang selesai disimpan
    protected function afterSave(): void
    {
        $so = $this->record;
        
        // Paksa sistem memuat ulang data barang dari database (yang baru saja dihapus/ditambah)
        $so->load('items'); 

        $total = 0;
        foreach ($so->items as $item) {
            $qty = (float) $item->qty;
            $price = (float) $item->unit_price;
            $lineTotal = $qty * $price;
            
            // Hitung ulang total per baris (jika qty diubah)
            $item->update(['line_total' => $lineTotal]);
            
            $total += $lineTotal;
        }
        
        // Timpa grand_total dengan hasil hitungan yang sudah pasti benar
        $so->update(['grand_total' => $total]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}