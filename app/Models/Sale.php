<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $guarded = [];
    protected static $isRecalculating = false; 

    public function items() { return $this->hasMany(SaleItem::class); }
    public function payments() { return $this->hasMany(SalePayment::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function cashier() { return $this->belongsTo(User::class, 'cashier_id'); }
    public function salesOrder() { return $this->belongsTo(SalesOrder::class); }

    public function recalculateTotals()
    {
        if (static::$isRecalculating) return;
        static::$isRecalculating = true;

        $subtotal = $this->items()->sum('line_total');
        $paidAmount = $this->payments()->sum('amount');
        
        $taxPercent = (float)($this->tax_percent ?? 0);
        $discount = (float)($this->discount_amount ?? 0);
        $shipping = (float)($this->shipping_cost ?? 0);
        $downPayment = (float)($this->down_payment ?? 0);

        $taxAmount = ($subtotal - $discount) * ($taxPercent / 100);
        $grandTotal = $subtotal - $discount + $taxAmount + $shipping;

        $hasCash = $this->payments()->where('payment_method', 'cash')->exists();
        $setting = Setting::first();
        $roundingAmount = 0;

        if ($hasCash && $setting && $setting->rounding_type !== 'none') {
            $denom = $setting->rounding_denomination;
            $roundedTotal = $grandTotal;
            
            if ($setting->rounding_type === 'up') {
                $roundedTotal = ceil($grandTotal / $denom) * $denom;
            } else {
                $roundedTotal = floor($grandTotal / $denom) * $denom;
            }
            
            $roundingAmount = $roundedTotal - $grandTotal;
            $grandTotal = $roundedTotal;
        }

        $status = 'unpaid';
        $sisaTagihan = $grandTotal - $downPayment;
        
        if ($paidAmount >= $sisaTagihan && $paidAmount > 0) {
            $status = 'paid';
        } elseif ($paidAmount > 0) {
            $status = 'partial';
        }

        $changeAmount = max(0, $paidAmount - $sisaTagihan);

        $this->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'rounding_amount' => $roundingAmount,
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'change_amount' => $changeAmount,
            'payment_status' => $status,
        ]);

        $this->syncJournal();
        static::$isRecalculating = false;
    }

    public function syncJournal()
    {
        $subtotal = $this->subtotal;
        $discount = $this->discount_amount;
        $tax = $this->tax_amount;
        $shipping = $this->shipping_cost;
        $rounding = $this->rounding_amount;
        $grandTotal = $this->grand_total;
        $downPayment = $this->down_payment;
        $totalCogs = $this->items()->sum('cogs_total');

        // Hapus jurnal invoice lama (jika transaksi diedit)
        \App\Models\Journal::where('source_type', 'sales')->where('source_id', $this->id)->delete();

        if ($grandTotal > 0) {
            $journal = \App\Models\Journal::create([
                'journal_no' => 'INV-' . date('YmdHis') . '-' . $this->id,
                'journal_date' => $this->sale_date,
                'branch_id' => $this->branch_id,
                'source_type' => 'sales',
                'source_id' => $this->id,
                'description' => 'Invoice Penjualan ' . $this->invoice_no,
                'journal_type' => 'otomatis',
                'total_debit' => $grandTotal + $totalCogs,
                'total_credit' => $grandTotal + $totalCogs,
                'created_by' => $this->cashier_id,
            ]);

            $revenueAcc = \App\Models\Account::where('code', '4100')->value('id') ?? 1;
            $discountAcc = \App\Models\Account::where('code', '4900')->value('id') ?? 1;
            $taxAcc = \App\Models\Account::where('code', '2120')->value('id') ?? 1;
            $shippingAcc = \App\Models\Account::where('code', '4104')->value('id') ?? $revenueAcc;
            $roundingIncomeAcc = \App\Models\Account::where('code', '4105')->value('id') ?? $revenueAcc;
            $roundingExpenseAcc = \App\Models\Account::where('code', '5400')->value('id') ?? $revenueAcc;
            $hppAcc = \App\Models\Account::where('code', '5100')->value('id') ?? 1;
            $inventoryAcc = \App\Models\Account::where('code', '1130')->value('id') ?? 1;
            
            // Akun Piutang Usaha
            $piutangAcc = \App\Models\Account::where('code', '1120')->value('id') ?? 1; 
            $dpAcc = \App\Models\Account::where('code', '2110')->value('id') ?? 1;

            // --- DEBIT ---
            // Catat Piutang Penuh (Grand Total)
            $journal->details()->create(['account_id' => $piutangAcc, 'debit' => $grandTotal, 'credit' => 0, 'memo' => 'Piutang Penjualan']);
            
            // Jika ada DP dari SO, kita potong piutangnya di sini
            if ($downPayment > 0) {
                $journal->details()->create(['account_id' => $dpAcc, 'debit' => $downPayment, 'credit' => 0, 'memo' => 'Pemakaian DP']);
            }

            if ($discount > 0) {
                $journal->details()->create(['account_id' => $discountAcc, 'debit' => $discount, 'credit' => 0, 'memo' => 'Diskon']);
            }
            if ($totalCogs > 0) {
                $journal->details()->create(['account_id' => $hppAcc, 'debit' => $totalCogs, 'credit' => 0, 'memo' => 'HPP Penjualan']);
            }

            // --- KREDIT ---
            $journal->details()->create(['account_id' => $revenueAcc, 'debit' => 0, 'credit' => $subtotal, 'memo' => 'Pendapatan Barang']);
            if ($shipping > 0) {
                $journal->details()->create(['account_id' => $shippingAcc, 'debit' => 0, 'credit' => $shipping, 'memo' => 'Ongkos Kirim']);
            }
            if ($tax > 0) {
                $journal->details()->create(['account_id' => $taxAcc, 'debit' => 0, 'credit' => $tax, 'memo' => 'PPN Keluaran']);
            }
            if ($rounding > 0) {
                $journal->details()->create(['account_id' => $roundingIncomeAcc, 'debit' => 0, 'credit' => $rounding, 'memo' => 'Pendapatan Pembulatan']);
            } elseif ($rounding < 0) {
                $journal->details()->create(['account_id' => $roundingExpenseAcc, 'debit' => abs($rounding), 'credit' => 0, 'memo' => 'Beban Pembulatan']);
            }
            if ($totalCogs > 0) {
                $journal->details()->create(['account_id' => $inventoryAcc, 'debit' => 0, 'credit' => $totalCogs, 'memo' => 'Pengurangan Persediaan']);
            }
        }
    }
}