<?php

namespace App\Filament\Resources\PurchaseResource\Pages;

use App\Filament\Resources\PurchaseResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Journal;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function afterCreate(): void
    {
        $purchase = $this->record;

        // Update status PO jika pembelian ini berasal dari PO
        // Update qty_received dan cek status PO
        if ($purchase->purchase_order_id) {
            $po = \App\Models\PurchaseOrder::with('items')->find($purchase->purchase_order_id);
            if ($po) {
                // 1. Tambahkan qty yang baru masuk ke qty_received di PO
                foreach ($purchase->items as $item) {
                    $poItem = $po->items()->where('product_id', $item->product_id)->first();
                    if ($poItem) {
                        $poItem->increment('qty_received', $item->qty);
                    }
                }

                // 2. Cek apakah semua barang sudah diterima penuh
                // Jika ada barang yang qty_received-nya masih kurang dari qty pesanan, berarti belum selesai (Outstanding)
                $isComplete = $po->items()->whereColumn('qty_received', '<', 'qty')->doesntExist();

                // 3. Ubah status PO
                if ($isComplete) {
                    $po->update(['status' => 'received']); // Selesai semua
                } else {
                    // Jika belum selesai, biarkan statusnya 'ordered' (atau 'partial' jika Anda punya status itu)
                    $po->update(['status' => 'ordered']); 
                }
            }
        }
                
        DB::transaction(function () use ($purchase) {
            // 1. BUAT JURNAL AKUNTANSI (Debit Persediaan, Kredit Kas)
            $journal = Journal::create([
                'journal_no' => 'JV-' . date('YmdHis'),
                'journal_date' => $purchase->purchase_date,
                'branch_id' => $purchase->branch_id,
                'source_type' => 'purchase',
                'source_id' => $purchase->id,
                'description' => 'Pembelian Stok ' . $purchase->purchase_no,
                'total_debit' => $purchase->total_amount,
                'total_credit' => $purchase->total_amount,
                'created_by' => auth()->id(),
            ]);

            // Debit: Persediaan Barang (Asumsi ID 8 = Persediaan Frame)
            // CATATAN: Sesuaikan angka 8 dengan ID akun Persediaan di database Anda
            $journal->details()->create([
                'account_id' => 8, 
                'debit' => $purchase->total_amount,
                'credit' => 0,
                'memo' => 'Penambahan Persediaan dari ' . $purchase->purchase_no
            ]);

            // Kredit: Kas / Bank (Asumsi ID 3 = Kas Pusat)
            $journal->details()->create([
                'account_id' => 3, 
                'debit' => 0,
                'credit' => $purchase->total_amount,
                'memo' => 'Pembayaran Pembelian ' . $purchase->purchase_no
            ]);

            // 2. TAMBAH STOK & HITUNG MOVING AVERAGE
            foreach ($purchase->items as $item) {
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $purchase->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

                $qty_old = $balance->qty_on_hand;
                $cost_old = $balance->avg_cost;
                $qty_in = $item->qty;
                $cost_in = $item->unit_cost;

                // Rumus Moving Average
                if (($qty_old + $qty_in) > 0) {
                    $new_avg_cost = (($qty_old * $cost_old) + ($qty_in * $cost_in)) / ($qty_old + $qty_in);
                } else {
                    $new_avg_cost = $cost_in;
                }

                // Update saldo stok
                $balance->update([
                    'qty_on_hand' => $qty_old + $qty_in,
                    'avg_cost' => $new_avg_cost
                ]);

                // Catat pergerakan stok masuk
                StockMovement::create([
                    'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                    'movement_date' => $purchase->purchase_date,
                    'branch_id' => $purchase->branch_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'in_purchase',
                    'qty' => $qty_in, // Nilai positif menandakan masuk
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