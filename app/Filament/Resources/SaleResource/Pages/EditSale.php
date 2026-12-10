<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Resources\Pages\EditRecord;
use App\Models\StockBalance;

class EditSale extends EditRecord
{
    protected static string $resource = SaleResource::class;

    protected function afterSave(): void
    {
        $sale = $this->record;
        $sale->load('items');

        // Ambil nilai HPP dari gudang untuk dimasukkan ke item transaksi
        foreach ($sale->items as $item) {
            // Kita paksa update setiap kali disimpan agar nilainya akurat
            $balance = StockBalance::where('product_id', $item->product_id)
                ->where('branch_id', $sale->branch_id)
                ->first();
            
            if ($balance) {
                $item->update([
                    'cogs_per_unit' => $balance->avg_cost,
                    'cogs_total' => $balance->avg_cost * $item->qty
                ]);
            }
        }

        // Hitung ulang total dan perbarui jurnal (termasuk HPP)
        $sale->recalculateTotals();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}