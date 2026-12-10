<?php

namespace App\Observers;

use App\Models\SalePayment;
use App\Models\Journal;
use App\Models\Account;

class SalePaymentObserver
{
    public function created(SalePayment $payment): void
    {
        $sale = $payment->sale;
        if (!$sale) return;

        $cashAcc = Account::where('code', '1101')->value('id') ?? 1;
        $piutangAcc = Account::where('code', '1120')->value('id') ?? 1;

        $journal = Journal::create([
            'journal_no' => 'KWT-' . date('YmdHis') . '-' . $payment->id,
            'journal_date' => $payment->created_at ?? now(),
            'branch_id' => $sale->branch_id,
            'source_type' => 'sale_payment',
            'source_id' => $payment->id,
            'description' => 'Kwitansi Pembayaran ' . $sale->invoice_no,
            'journal_type' => 'otomatis',
            'total_debit' => $payment->amount,
            'total_credit' => $payment->amount,
            'created_by' => auth()->id() ?? $sale->cashier_id,
        ]);

        $journal->details()->create(['account_id' => $cashAcc, 'debit' => $payment->amount, 'credit' => 0, 'memo' => 'Penerimaan Kas']);
        $journal->details()->create(['account_id' => $piutangAcc, 'debit' => 0, 'credit' => $payment->amount, 'memo' => 'Pengurangan Piutang']);
    }
}