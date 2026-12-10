<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function items() { return $this->hasMany(SalesOrderItem::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public function recalculateTotals()
    {
        $subtotal = $this->items()->sum('line_total');
        $discount = (float)($this->discount_amount ?? 0);
        $taxPercent = (float)($this->tax_percent ?? 0);
        $shipping = (float)($this->shipping_cost ?? 0);

        $taxAmount = ($subtotal - $discount) * ($taxPercent / 100);
        $grandTotal = $subtotal - $discount + $taxAmount + $shipping;

        $this->update([
            'grand_total' => $grandTotal,
            'tax_amount' => $taxAmount,
        ]);

        $this->syncJournal();
    }

    public function syncJournal()
    {
        // Hapus jurnal DP lama jika ada (jika SO diedit)
        \App\Models\Journal::where('source_type', 'sales_order')->where('source_id', $this->id)->delete();

        if ($this->down_payment > 0) {
            $journal = \App\Models\Journal::create([
                'journal_no' => 'JV-DP-' . date('YmdHis') . '-' . $this->id,
                'journal_date' => $this->so_date,
                'branch_id' => $this->branch_id,
                'source_type' => 'sales_order',
                'source_id' => $this->id,
                'description' => 'Uang Muka SO ' . $this->so_no,
                'journal_type' => 'otomatis',
                'total_debit' => $this->down_payment,
                'total_credit' => $this->down_payment,
                'created_by' => auth()->id() ?? 1,
            ]);

            $cashAcc = \App\Models\Account::where('code', '1101')->value('id');
            $dpAcc = \App\Models\Account::where('code', '2110')->value('id'); // Uang Muka Pelanggan

            if ($cashAcc && $dpAcc) {
                $journal->details()->create([
                    'account_id' => $cashAcc,
                    'debit' => $this->down_payment,
                    'credit' => 0,
                    'memo' => 'Penerimaan DP'
                ]);

                $journal->details()->create([
                    'account_id' => $dpAcc,
                    'debit' => 0,
                    'credit' => $this->down_payment,
                    'memo' => 'Uang Muka Pelanggan'
                ]);
            }
        }
    }
}