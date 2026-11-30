<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pengiriman Pesanan - ToTap Store</title>
</head>
<body style="margin:0; padding:24px; background:#f3f4f6; font-family: Arial, Helvetica, sans-serif; color:#111827;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:16px; padding:32px; border:1px solid #e5e7eb;">
        <h1 style="font-size:20px; margin:0 0 8px;">Pesanan Anda Sudah Diproses</h1>
        <p style="font-size:14px; color:#374151; line-height:1.6; margin:0 0 16px;">
            Halo {{ $transaction->user->name ?? 'Pelanggan' }}, pesanan Anda di ToTap Store sudah selesai diproses.
            Bukti pengirimannya kami lampirkan pada email ini sebagai gambar.
        </p>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:16px;">
            <tr>
                <td style="padding:8px 0; color:#6b7280; width:40%;">No. Invoice</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $transaction->id }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Layanan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $transaction->game->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Item</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $transaction->gameProduct->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Tujuan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $transaction->target_field_1 }}@if($transaction->target_field_2) ({{ $transaction->target_field_2 }})@endif</td>
            </tr>
            @if(!empty($transaction->transfer_nominal))
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Nominal Transfer</td>
                <td style="padding:8px 0; font-weight:bold;">Rp{{ number_format($transaction->transfer_nominal, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Total Bayar</td>
                <td style="padding:8px 0; font-weight:bold;">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</td>
            </tr>
        </table>

        @if(!empty($note))
        <div style="background:#eef2ff; border:1px solid #c7d2fe; border-radius:12px; padding:14px 16px; font-size:14px; line-height:1.6; margin-bottom:16px;">
            <strong>Catatan dari ToTap Store:</strong><br>{{ $note }}
        </div>
        @endif

        <p style="font-size:13px; color:#6b7280; line-height:1.6; margin:0;">
            Simpan email ini sebagai bukti transaksi Anda. Jika ada kendala, hubungi kami melalui WhatsApp yang tertera di situs ToTap Store dengan menyebutkan nomor invoice di atas.
        </p>
        <p style="font-size:13px; color:#6b7280; margin:16px 0 0;">Terima kasih sudah berbelanja di ToTap Store.</p>
    </div>
</body>
</html>
