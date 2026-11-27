<?php

namespace App\Filament\Resources\SalesOrderResource\Pages;

use App\Filament\Resources\SalesOrderResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class CreateSalesOrder extends CreateRecord
{
    protected static string $resource = SalesOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        
        $total = 0;
        // Hitung Total dan Line Total SEBELUM disimpan
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $key => $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);
                $lineTotal = $qty * $price;
                
                // Masukkan line_total ke dalam data agar ikut tersimpan ke database
                $data['items'][$key]['line_total'] = $lineTotal;
                
                $total += $lineTotal;
            }
        }
        
        // Masukkan grand_total ke dalam data
        $data['grand_total'] = $total;

        return $data;
    }

    protected function afterCreate(): void
    {
        $so = $this->record;
        
        // Paksa sistem memuat data barang yang baru saja disimpan
        $so->load('items'); 

        DB::transaction(function () use ($so) {
            foreach ($so->items as $item) {
                // Cari saldo stok
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $so->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

                // Catat pergerakan stok keluar
                StockMovement::create([
                    'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                    'movement_date' => $so->so_date,
                    'branch_id' => $so->branch_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'out_sale',
                    'qty' => -$item->qty,
                    'unit_cost' => $balance->avg_cost,
                    'source_type' => 'sales_order',
                    'source_id' => $so->id,
                    'created_by' => auth()->id(),
                ]);

                // Kurangi saldo stok
                $balance->decrement('qty_on_hand', $item->qty);
            }
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}