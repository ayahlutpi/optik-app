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
        return $data;
    }

    protected function afterCreate(): void
    {
        $so = $this->record;
        $so->load('items'); 

        DB::transaction(function () use ($so) {
            foreach ($so->items as $item) {
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $so->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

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

                $balance->decrement('qty_on_hand', $item->qty);
            }
        });

        // Hitung total dan buat jurnal DP
        $so->recalculateTotals();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}