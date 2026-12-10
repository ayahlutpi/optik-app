<?php

namespace App\Http\Controllers;

use App\Models\SalePayment;
use Barryvdh\DomPDF\Facade\Pdf;

class SalePaymentController extends Controller
{
    public function printReceipt(SalePayment $payment)
    {
        // Muat relasi agar data pelanggan dan cabang bisa diakses
        $payment->load(['sale.customer', 'sale.branch']);
        
        $pdf = Pdf::loadView('pdf.kwitansi', compact('payment'));
        
        // Atur ukuran kertas struk kasir (80mm)
        $pdf->setPaper([0, 0, 226, 400], 'portrait'); 
        
        return $pdf->stream('Kwitansi-' . $payment->id . '.pdf');
    }
}