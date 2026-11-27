<?php

namespace App\Observers;

use App\Models\Sale;
use App\Models\Journal;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class SaleObserver
{
    public function created(Sale $sale): void
    {
        DB::transaction(function () use ($sale) {
            // 1. BUAT JURNAL AKUNTANSI
            // Asumsi sederhana: Kas bertambah, Pendapatan bertambah
            // (Nanti bisa dikembangkan untuk HPP dan PPN)
            $journal = Journal::create([
                'journal_no' => 'JV-' . date('YmdHis'),
                'journal_date' => $sale->sale_date,
                'branch_id' => $sale->branch_id,
                'source_type' => 'sales',
                'source_id' => $sale->id,
                'description' => 'Penjualan Kasir ' . $sale->invoice_no,
                'total_debit' => $sale->grand_total,
                'total_credit' => $sale->grand_total,
                'created_by' => $sale->cashier_id,
            ]);

            // Debit: Kas (Gunakan ID akun 3 = Kas Pusat)
            $journal->details()->create([
                'account_id' => 3, // Sesuaikan dengan ID akun Kas di database Anda
                'debit' => $sale->grand_total,
                'credit' => 0,
                'memo' => 'Penerimaan Kas dari ' . $sale->invoice_no
            ]);

            // Kredit: Pendapatan Penjualan (Gunakan ID akun 26 = Penjualan Frame)
            $journal->details()->create([
                'account_id' => 26, // Sesuaikan dengan ID akun Pendapatan di database Anda
                'debit' => 0,
                'credit' => $sale->grand_total,
                'memo' => 'Pendapatan dari ' . $sale->invoice_no
            ]);

            // 2. POTONG STOK BARANG
            foreach ($sale->items as $item) {
                // Cari saldo stok saat ini
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $sale->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

                // Catat pergerakan stok keluar
                StockMovement::create([
                    'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                    'movement_date' => $sale->sale_date,
                    'branch_id' => $sale->branch_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'out_sale',
                    'qty' => -$item->qty, // Nilai minus menandakan keluar
                    'unit_cost' => $balance->avg_cost,
                    'source_type' => 'sales',
                    'source_id' => $sale->id,
                    'created_by' => $sale->cashier_id,
                ]);

                // Kurangi saldo stok
                $balance->decrement('qty_on_hand', $item->qty);
            }
        });
    }
}