<?php

namespace App\Filament\Resources\PurchaseResource\Pages;

use App\Filament\Resources\PurchaseResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Journal;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Account;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;

    // 1. Set User (Total diurus oleh Observer)
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        return $data;
    }

    // 2. Proses setelah pembelian tersimpan
    protected function afterCreate(): void
    {
        $purchase = $this->record;
        $purchase->load('items'); // Paksa muat data barang

        // A. Update qty_received dan cek status PO
        if ($purchase->purchase_order_id) {
            $po = PurchaseOrder::with('items')->find($purchase->purchase_order_id);
            if ($po) {
                foreach ($purchase->items as $item) {
                    $poItem = $po->items()->where('product_id', $item->product_id)->first();
                    if ($poItem) {
                        $poItem->increment('qty_received', $item->qty);
                    }
                }

                // Cek apakah masih ada barang yang belum diterima penuh
                $isComplete = $po->items()->whereColumn('qty_received', '<', 'qty')->doesntExist();

                if ($isComplete) {
                    $po->update(['status' => 'received']);
                } else {
                    $po->update(['status' => 'ordered']); // Biarkan outstanding
                }
            }
        }

        DB::transaction(function () use ($purchase) {
            // Ambil grand total terbaru dari database
            $totalAmount = $purchase->fresh()->total_amount;

            // B. BUAT JURNAL AKUNTANSI (Debit Persediaan, Kredit Kas)
            $inventoryAcc = Account::where('code', '1130')->value('id') ?? 1; 
            $cashAcc = Account::where('code', '1101')->value('id') ?? 1;

            if ($totalAmount > 0) {
                $journal = Journal::create([
                    'journal_no' => 'JV-' . date('YmdHis'),
                    'journal_date' => $purchase->purchase_date,
                    'branch_id' => $purchase->branch_id,
                    'source_type' => 'purchase',
                    'source_id' => $purchase->id,
                    'description' => 'Pembelian Stok ' . $purchase->purchase_no,
                    'total_debit' => $totalAmount,
                    'total_credit' => $totalAmount,
                    'created_by' => auth()->id(),
                ]);

                $journal->details()->create([
                    'account_id' => $inventoryAcc,
                    'debit' => $totalAmount,
                    'credit' => 0,
                    'memo' => 'Penambahan Persediaan dari ' . $purchase->purchase_no
                ]);

                $journal->details()->create([
                    'account_id' => $cashAcc,
                    'debit' => 0,
                    'credit' => $totalAmount,
                    'memo' => 'Pembayaran Pembelian ' . $purchase->purchase_no
                ]);
            }

            // C. TAMBAH STOK & HITUNG MOVING AVERAGE
            foreach ($purchase->items as $item) {
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $purchase->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

                $qty_old = $balance->qty_on_hand;
                $cost_old = $balance->avg_cost;
                $qty_in = $item->qty;
                $cost_in = $item->unit_cost;

                if (($qty_old + $qty_in) > 0) {
                    $new_avg_cost = (($qty_old * $cost_old) + ($qty_in * $cost_in)) / ($qty_old + $qty_in);
                } else {
                    $new_avg_cost = $cost_in;
                }

                $balance->update([
                    'qty_on_hand' => $qty_old + $qty_in,
                    'avg_cost' => $new_avg_cost
                ]);

                StockMovement::create([
                    'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                    'movement_date' => $purchase->purchase_date,
                    'branch_id' => $purchase->branch_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'in_purchase',
                    'qty' => $qty_in,
                    'unit_cost' => $cost_in,
                    'source_type' => 'purchase',
                    'source_id' => $purchase->id,
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}