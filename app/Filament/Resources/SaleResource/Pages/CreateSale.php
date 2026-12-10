<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\DB;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['cashier_id'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        $sale = $this->record;
        $sale->load('items'); 

        DB::transaction(function () use ($sale) {
            if ($sale->sales_order_id) {
                $so = SalesOrder::find($sale->sales_order_id);
                if ($so) $so->update(['status' => 'selesai']);
            } else {
                foreach ($sale->items as $item) {
                    $balance = StockBalance::firstOrCreate(
                        ['product_id' => $item->product_id, 'branch_id' => $sale->branch_id],
                        ['qty_on_hand' => 0, 'avg_cost' => 0]
                    );

                    // Simpan snapshot HPP saat transaksi
                    $itemCogs = $balance->avg_cost * $item->qty;
                    $item->update([
                        'cogs_per_unit' => $balance->avg_cost,
                        'cogs_total' => $itemCogs
                    ]);

                    StockMovement::create([
                        'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                        'movement_date' => $sale->sale_date,
                        'branch_id' => $sale->branch_id,
                        'product_id' => $item->product_id,
                        'movement_type' => 'out_sale',
                        'qty' => -$item->qty,
                        'unit_cost' => $balance->avg_cost,
                        'source_type' => 'sales',
                        'source_id' => $sale->id,
                        'created_by' => $sale->cashier_id,
                    ]);

                    $balance->decrement('qty_on_hand', $item->qty);
                }
            }
            // Panggil fungsi hitung ulang & jurnal
            $sale->recalculateTotals();
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}