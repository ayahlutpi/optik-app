<!DOCTYPE html>
<html>
<head>
    <title>Surat Pesanan {{ $salesOrder->so_no }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .header h2 { margin: 0; font-size: 16px; }
        .header h3 { margin: 10px 0 0 0; font-size: 14px; }
        .info td { padding: 2px 0; }
        .table-items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table-items th { border-bottom: 1px dashed #000; text-align: left; padding: 5px 0; }
        .table-items td { padding: 5px 0; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .lens { font-size: 10px; color: #444; margin-top: 2px; }
        .footer { text-align: center; font-size: 10px; margin-top: 20px; }
        
        /* Perbaikan style barcode */
        .barcode-container { text-align: center; margin-top: 15px; margin-bottom: 5px; width: 100%; }
        .barcode-container img { max-width: 100%; height: 40px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>OPTIK SEHAT</h2>
        <p>{{ $salesOrder->branch->name ?? 'Cabang Pusat' }}</p>
        <p>Telp: {{ $salesOrder->branch->phone ?? '-' }}</p>
        <h3>SURAT PESANAN</h3>
    </div>

    <table class="info" width="100%">
        <tr>
            <td><b>No. SO:</b> {{ $salesOrder->so_no }}</td>
            <td class="text-right"><b>Tgl:</b> {{ \Carbon\Carbon::parse($salesOrder->so_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><b>Pelanggan:</b> {{ $salesOrder->customer->name ?? 'Umum' }}</td>
            <td class="text-right"><b>Dokter:</b> {{ $salesOrder->doctor_name ?? '-' }}</td>
        </tr>
        <tr>
            <td colspan="2"><b>Estimasi Selesai:</b> {{ $salesOrder->completion_date ? \Carbon\Carbon::parse($salesOrder->completion_date)->format('d/m/Y') : '-' }}</td>
        </tr>
    </table>

    <table class="table-items">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($salesOrder->items as $item)
            <tr>
                <td>
                    {{ $item->product->name ?? '-' }}
                    @if($item->od_sph !== null)
                        <div class="lens">
                            <b>OD:</b> Sph {{ $item->od_sph }}, Cyl {{ $item->od_cyl }}, Axis {{ $item->od_axis }}<br>
                            <b>OS:</b> Sph {{ $item->os_sph }}, Cyl {{ $item->os_cyl }}, Axis {{ $item->os_axis }}
                        </div>
                    @endif
                </td>
                <td class="text-center">{{ (float)$item->qty }}</td>
                <td class="text-right">{{ number_format($item->line_total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 10px;">
        <table width="100%">
            <tr>
                <td><b>Grand Total</b></td>
                <td class="text-right"><b>Rp {{ number_format($salesOrder->grand_total, 0, ',', '.') }}</b></td>
            </tr>
            <tr>
                <td><b>Uang Muka (DP)</b></td>
                <td class="text-right">Rp {{ number_format($salesOrder->down_payment, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><b>Sisa Tagihan</b></td>
                <td class="text-right" style="color: red;"><b>Rp {{ number_format($salesOrder->grand_total - $salesOrder->down_payment, 0, ',', '.') }}</b></td>
            </tr>
        </table>
    </div>

    {{-- BAGIAN BARCODE YANG SUDAH DIPERKECIL --}}
    <div class="barcode-container">
        @php
            $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
            // Parameter ke-3 (1) adalah widthFactor (ketebalan garis), parameter ke-4 (40) adalah tinggi gambar
            $barcode = base64_encode($generator->getBarcode($salesOrder->so_no, $generator::TYPE_CODE_128, 1, 40));
        @endphp
        <img src="data:image/png;base64,{{ $barcode }}">
    </div>

    <div class="footer">
        <p>Tunjukkan surat ini saat pengambilan kacamata.</p>
        <p>Terima kasih!</p>
    </div>
</body>
</html>