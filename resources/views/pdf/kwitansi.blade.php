<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .header h2 { margin: 0; font-size: 16px; }
        .header h3 { margin: 5px 0 0 0; font-size: 14px; }
        .info td { padding: 3px 0; }
        .amount-box { border: 1px dashed #000; padding: 10px; text-align: center; margin: 15px 0; }
        .amount-box h1 { margin: 0; font-size: 20px; }
        .footer { text-align: center; font-size: 10px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>OPTIK SEHAT</h2>
        <p>{{ $payment->sale->branch->name ?? 'Cabang Pusat' }}</p>
        <h3>KWITANSI PEMBAYARAN</h3>
    </div>

    <table class="info" width="100%">
        <tr>
            <td><b>No. Kwitansi:</b> KWT-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</td>
            <td class="text-right"><b>Tgl:</b> {{ \Carbon\Carbon::parse($payment->created_at)->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><b>No. Invoice:</b> {{ $payment->sale->invoice_no }}</td>
            <td class="text-right"><b>Pelanggan:</b> {{ $payment->sale->customer->name ?? 'Umum' }}</td>
        </tr>
    </table>

    <div class="amount-box">
        <p style="margin: 0; font-size: 12px;">Telah diterima pembayaran sebesar:</p>
        <h1>Rp {{ number_format($payment->amount, 0, ',', '.') }}</h1>
        <p style="margin: 5px 0 0 0; font-size: 11px;">Metode: {{ strtoupper($payment->payment_method) }}</p>
    </div>

    <table width="100%">
        <tr>
            <td>Sisa Tagihan Sebelumnya:</td>
            <td class="text-right">Rp {{ number_format($payment->sale->grand_total - ($payment->sale->down_payment ?? 0) - ($payment->sale->paid_amount - $payment->amount), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><b>Sisa Tagihan Sekarang:</b></td>
            <td class="text-right"><b>Rp {{ number_format(max(0, $payment->sale->grand_total - ($payment->sale->down_payment ?? 0) - $payment->sale->paid_amount), 0, ',', '.') }}</b></td>
        </tr>
    </table>

    <div class="footer">
        <p>Terima kasih atas pembayaran Anda.</p>
        <p>Kwitansi ini sah sebagai bukti penerimaan uang.</p>
    </div>
</body>
</html>