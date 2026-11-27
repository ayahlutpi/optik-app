<?php

namespace App\Filament\Resources\StockAdjustmentResource\Pages;

use App\Filament\Resources\StockAdjustmentResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Journal;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

class CreateStockAdjustment extends CreateRecord
{
    protected static string $resource = StockAdjustmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['adjustment_no'] = 'ADJ-' . date('YmdHis') . '-' . rand(100, 999); 
        return $data;
    }

    protected function afterCreate(): void
    {
        $adjustment = $this->record;

        DB::transaction(function () use ($adjustment) {
            // CARI ID AKUN SECARA DINAMIS BERDASARKAN KODE COA
            $inventoryAcc = Account::where('code', '1130')->value('id') ?? 1; // Persediaan Frame
            $priveAcc     = Account::where('code', '3300')->value('id') ?? 1; // Prive
            $lossAcc      = Account::where('code', '5400')->value('id') ?? 1; // Beban Lain-lain (sebagai kehilangan)
            $cashAcc      = Account::where('code', '1101')->value('id') ?? 1; // Kas Pusat

            // Default Jurnal
            $debitAccount = $cashAcc;
            $creditAccount = $inventoryAcc;

            // Tentukan Akun berdasarkan Tipe Penyesuaian
            if (in_array($adjustment->type, ['damaged', 'lost'])) {
                $debitAccount = $lossAcc;
                $creditAccount = $inventoryAcc;
            } elseif ($adjustment->type === 'personal_use') {
                $debitAccount = $priveAcc;
                $creditAccount = $inventoryAcc;
            } elseif (in_array($adjustment->type, ['found', 'return'])) {
                $debitAccount = $inventoryAcc;
                $creditAccount = $lossAcc;
            }

            $totalValue = 0;

            // LOOPING BARANG UNTUK HITUNG STOK & NILAI
            foreach ($adjustment->items as $item) {
                $balance = StockBalance::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $adjustment->branch_id],
                    ['qty_on_hand' => 0, 'avg_cost' => 0]
                );

                $qty = $item->qty;
                $avgCost = $balance->avg_cost;
                
                // Jika barang keluar, qty dibuat minus
                $isOut = in_array($adjustment->type, ['damaged', 'lost', 'personal_use']);
                $qtyChange = $isOut ? -$qty : $qty;

                // Hitung nilai total untuk jurnal
                $totalValue += abs($qty * $avgCost);

                // Update Saldo Stok
                $balance->increment('qty_on_hand', $qtyChange);

                // Catat Riwayat Pergerakan Stok
                StockMovement::create([
                    'movement_no' => 'SM-' . date('YmdHis') . '-' . $item->product_id,
                    'movement_date' => $adjustment->adjustment_date,
                    'branch_id' => $adjustment->branch_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'adjust_' . $adjustment->type,
                    'qty' => $qtyChange,
                    'unit_cost' => $avgCost,
                    'source_type' => 'adjustment',
                    'source_id' => $adjustment->id,
                    'created_by' => auth()->id(),
                ]);
            }

            // BUAT JURNAL AKUNTANSI
            if ($totalValue > 0) {
                $journal = Journal::create([
                    'journal_no' => 'JV-' . date('YmdHis'),
                    'journal_date' => $adjustment->adjustment_date,
                    'branch_id' => $adjustment->branch_id,
                    'source_type' => 'adjustment',
                    'source_id' => $adjustment->id,
                    'description' => 'Penyesuaian Stok: ' . $adjustment->type . ' (' . $adjustment->adjustment_no . ')',
                    'total_debit' => $totalValue,
                    'total_credit' => $totalValue,
                    'created_by' => auth()->id(),
                ]);

                $journal->details()->create([
                    'account_id' => $debitAccount,
                    'debit' => $totalValue,
                    'credit' => 0,
                    'memo' => 'Penyesuaian ' . $adjustment->type
                ]);

                $journal->details()->create([
                    'account_id' => $creditAccount,
                    'debit' => 0,
                    'credit' => $totalValue,
                    'memo' => 'Penyesuaian ' . $adjustment->type
                ]);
            }
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}