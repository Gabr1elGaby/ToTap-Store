<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penarikan Komisi Reseller - ToTap Store</title>
</head>
<body style="margin:0; padding:24px; background:#f3f4f6; font-family: Arial, Helvetica, sans-serif; color:#111827;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:16px; padding:32px; border:1px solid #e5e7eb;">
        <h1 style="font-size:20px; margin:0 0 8px;">Penarikan Komisi Anda Sudah Dikirim</h1>
        <p style="font-size:14px; color:#374151; line-height:1.6; margin:0 0 16px;">
            Halo {{ $withdrawal->user->name ?? 'Reseller' }}, penarikan komisi reseller Anda di ToTap Store sudah selesai
            kami transfer. Bukti pengirimannya kami lampirkan pada email ini sebagai gambar.
        </p>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:16px;">
            <tr>
                <td style="padding:8px 0; color:#6b7280; width:40%;">Nominal Penarikan</td>
                <td style="padding:8px 0; font-weight:bold;">Rp{{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Biaya Penarikan</td>
                <td style="padding:8px 0; font-weight:bold;">Rp{{ number_format($withdrawal->fee, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Jumlah Diterima</td>
                <td style="padding:8px 0; font-weight:bold;">Rp{{ number_format($withdrawal->amount - $withdrawal->fee, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Tujuan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $withdrawal->destinationLabel() }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Nomor Tujuan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $withdrawal->account_number }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Nama Tujuan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $withdrawal->account_name }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#6b7280;">Tanggal Pengiriman</td>
                <td style="padding:8px 0; font-weight:bold;">{{ optional($withdrawal->proof_sent_at)->format('d F Y, H:i') ?? now()->format('d F Y, H:i') }}</td>
            </tr>
        </table>

        <p style="font-size:13px; color:#6b7280; line-height:1.6; margin:0;">
            Apabila dana belum masuk atau ada data yang tidak sesuai, silakan balas email ini atau hubungi admin ToTap Store.
            Terima kasih sudah menjadi reseller ToTap Store.
        </p>
    </div>
</body>
</html>
