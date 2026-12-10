<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;

class SaleController extends Controller
{
    public function printPdf(Sale $sale)
    {
        // Muat relasi agar data pelanggan, barang, dan pembayaran bisa diakses di PDF
        $sale->load(['items.product', 'customer', 'branch', 'payments']);

        // Render view blade ke dalam bentuk PDF
        $pdf = Pdf::loadView('pdf.invoice', compact('sale'));
        
        // Atur ukuran kertas menjadi struk kasir (misal: 80mm x 200mm)
        // Anda bisa mengubahnya menjadi 'A4' jika ingin mencetak invoice besar
        $pdf->setPaper([0, 0, 226, 600], 'portrait'); 

        // Tampilkan PDF di browser (stream) atau langsung download
        return $pdf->stream('Invoice-' . $sale->invoice_no . '.pdf');
    }
}