<?php
namespace App\Http\Controllers;
use App\Models\SalesOrder;
use Barryvdh\DomPDF\Facade\Pdf;

class SalesOrderController extends Controller
{
    public function printPdf(SalesOrder $salesOrder)
    {
        $salesOrder->load(['items.product', 'customer', 'branch']);
        $pdf = Pdf::loadView('pdf.sales-order', compact('salesOrder'));
        $pdf->setPaper([0, 0, 226, 600], 'portrait'); // Ukuran 80mm
        return $pdf->stream('SuratPesanan-' . $salesOrder->so_no . '.pdf');
    }
}