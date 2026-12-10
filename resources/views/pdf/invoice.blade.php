<!DOCTYPE html>
<html>
<head>
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header h2 { margin: 0; font-size: 16px; }
        .header p { margin: 2px 0; font-size: 10px; }
        
        .info {
            margin-bottom: 10px;
            width: 100%;
        }
        .info td { padding: 2px 0; }
        
        .item-block {
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dotted #ccc;
        }
        
        .item-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .item-table th {
            font-size: 11px;
            padding-bottom: 2px;
        }
        
        .item-table td {
            padding: 2px 0;
        }
        
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        
        .summary {
            border-top: 1px dashed #000;
            padding-top: 10px;
            margin-bottom: 10px;
        }
        .summary table { width: 100%; }
        .summary td { padding: 2px 0; }
        .summary .total { font-weight: bold; font-size: 13px; }
        
        .footer {
            text-align: center;
            font-size: 10px;
            margin-top: 20px;
            border-top: 1px dashed #000;
            padding-top: 10px;
        }
        
        /* Style untuk resep lensa */
        .lens-prescription {
            font-size: 10px;
            color: #000;
            margin-top: 5px;
            line-height: 1.3;
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>OPTIK SEHAT</h2>
        <p>{{ $sale->branch->name ?? 'Cabang Pusat' }}</p>
        <p>{{ $sale->branch->address ?? 'Jl. Merdeka No. 1, Jakarta' }}</p>
        <p>Telp: {{ $sale->branch->phone ?? '-' }}</p>
    </div>

    <table class="info">
        <tr>
            <td><b>No. Invoice:</b> {{ $sale->invoice_no }}</td>
            <td class="text-right"><b>Tanggal:</b> {{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><b>Pelanggan:</b> {{ $sale->customer->name ?? 'Umum' }}</td>
            <td class="text-right"><b>Kasir:</b> {{ $sale->cashier->name ?? '-' }}</td>
        </tr>
    </table>

    {{-- DAFTAR BARANG --}}
    @foreach($sale->items as $item)
    <div class="item-block">
        
        {{-- Nama Produk --}}
        <div class="font-bold" style="font-size: 12px; margin-bottom: 4px;">
            {{ $item->product->name ?? '-' }}
        </div>

        <table class="item-table">
            <thead>
                {{-- BARIS 1: HEADER QTY & HARGA --}}
                <tr>
                    <th style="text-align: left; width: 50%;">Qty</th>
                    <th style="text-align: right; width: 50%;">Harga</th>
                </tr>
            </thead>
            <tbody>
                {{-- BARIS 2: ANGKA QTY & HARGA --}}
                <tr>
                    <td style="text-align: left;">{{ (float)$item->qty }}</td>
                    <td style="text-align: right;">{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                </tr>
                {{-- BARIS 3: TOTAL --}}
                <tr>
                    <td colspan="2" style="text-align: right; padding-top: 4px;" class="font-bold">
                        Total: {{ number_format($item->line_total, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>

        {{-- BARIS 4: RESEP LENSA (JIKA ADA) --}}
        @if($item->od_sph !== null || $item->os_sph !== null)
            <div class="lens-prescription">
                <b>OD (Kanan):</b> 
                Sph {{ $item->od_sph ?? '0' }}, 
                Cyl {{ $item->od_cyl ?? '0' }}, 
                Axis {{ $item->od_axis ?? '0' }}
                @if($item->od_add || $item->od_pd)
                    <br>
                    <span style="padding-left: 15px;"></span>
                    @if($item->od_add) Add {{ $item->od_add }} @endif
                    @if($item->od_add && $item->od_pd) , @endif
                    @if($item->od_pd) PD {{ $item->od_pd }} @endif
                @endif
                <br>
                <b>OS (Kiri):</b> 
                Sph {{ $item->os_sph ?? '0' }}, 
                Cyl {{ $item->os_cyl ?? '0' }}, 
                Axis {{ $item->os_axis ?? '0' }}
                @if($item->os_add || $item->os_pd)
                    <br>
                    <span style="padding-left: 15px;"></span>
                    @if($item->os_add) Add {{ $item->os_add }} @endif
                    @if($item->os_add && $item->os_pd) , @endif
                    @if($item->os_pd) PD {{ $item->os_pd }} @endif
                @endif
            </div>
        @endif
    </div>
    @endforeach

    <div class="summary">
        <table>
            <tr>
                <td>Subtotal</td>
                <td class="text-right">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($sale->discount_amount > 0)
            <tr>
                <td>Diskon</td>
                <td class="text-right">- Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($sale->tax_amount > 0)
            <tr>
                <td>Pajak ({{ $sale->tax_percent ?? 11 }}%)</td>
                <td class="text-right">Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($sale->shipping_cost > 0)
            <tr>
                <td>Biaya Kirim</td>
                <td class="text-right">Rp {{ number_format($sale->shipping_cost, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if($sale->rounding_amount != 0)
            <tr>
                <td>Pembulatan</td>
                <td class="text-right">{{ $sale->rounding_amount > 0 ? '+' : '' }} Rp {{ number_format($sale->rounding_amount, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="total">
                <td>GRAND TOTAL</td>
                <td class="text-right">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
            </tr>
            
            @if($sale->down_payment > 0)
            <tr>
                <td>Uang Muka (DP)</td>
                <td class="text-right">- Rp {{ number_format($sale->down_payment, 0, ',', '.') }}</td>
            </tr>
            <tr class="font-bold">
                <td>Sisa Tagihan</td>
                <td class="text-right">Rp {{ number_format($sale->grand_total - $sale->down_payment, 0, ',', '.') }}</td>
            </tr>
            @endif

            <tr>
                <td>Dibayar ({{ strtoupper($sale->payments->first()->payment_method ?? 'CASH') }})</td>
                <td class="text-right">Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Kembalian</td>
                <td class="text-right">Rp {{ number_format($sale->change_amount ?? 0, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <p><b>GARANSI:</b> Frame 1 Bulan | Lensa 6 Bulan (Terhadap Peeling)</p>
        <p>Simpan struk ini sebagai bukti garansi yang sah.</p>
        <p>Terima kasih atas kunjungan Anda!</p>
    </div>

</body>
</html>