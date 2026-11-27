<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Journal;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Account;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\DB;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['cashier_id'] = auth()->id();
        
        // Set status lunas jika dibayar penuh
        if ($data['paid_amount'] >= $data['grand_total']) {
            $data['payment_status'] = 'paid';
        } elseif ($data['paid_amount'] > 0) {
            $data['payment_status'] = 'partial';
        } else {
            $data['payment_status'] = 'unpaid';
        }
        
        return $data;
    }

    protected function afterCreate(): void
    {
        $sale = $this->record;

        DB::transaction(function () use ($sale) {
            // 1. Update Status SO jika ditarik dari SO
            if ($sale->sales_order_id) {
                $so = SalesOrder::find($sale->sales_order_id);
                if ($so) {
                    $so->update(['status' => 'selesai']);
                }
            } 
            // 2. POTONG STOK HANYA JIKA BUKAN DARI SO (Penjualan Langsung)
            else {
                foreach ($sale->items as $item) {
                    $balance = StockBalance::firstOrCreate(
                        ['product_id' => $item->product_id, 'branch_id' => $sale->branch_id],
                        ['qty_on_hand' => 0, 'avg_cost' => 0]
                    );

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

            // 3. BUAT JURNAL AKUNTANSI (Selalu dibuat untuk Pendapatan)
            $cashAcc = Account::where('code', '1101')->value('id') ?? 1; // Kas
            $revenueAcc = Account::where('code', '4101')->value('id') ?? 1; // Pendapatan
            
            $journal = Journal::create([
                'journal_no' => 'JV-' . date('YmdHis'),
                'journal_date' => $sale->sale_date,
                'branch_id' => $sale->branch_id,
                'source_type' => 'sales',
                'source_id' => $sale->id,
                'description' => 'Penjualan ' . $sale->invoice_no,
                'total_debit' => $sale->grand_total,
                'total_credit' => $sale->grand_total,
                'created_by' => $sale->cashier_id,
            ]);

            $journal->details()->create([
                'account_id' => $cashAcc,
                'debit' => $sale->grand_total,
                'credit' => 0,
                'memo' => 'Penerimaan Kas dari ' . $sale->invoice_no
            ]);

            $journal->details()->create([
                'account_id' => $revenueAcc,
                'debit' => 0,
                'credit' => $sale->grand_total,
                'memo' => 'Pendapatan dari ' . $sale->invoice_no
            ]);
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}