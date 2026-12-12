<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $broadcastSubject }} - ToTap Store</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #0b1120;
            color: #e2e8f0;
            margin: 0;
            padding: 24px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #1e293b;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #334155;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%);
            padding: 28px 24px;
            text-align: center;
            border-bottom: 2px solid #38bdf8;
        }
        .header h1 {
            color: #ffffff;
            font-size: 22px;
            margin: 0 0 6px 0;
            font-weight: 800;
            letter-spacing: 0.5px;
        }
        .header p {
            color: #94a3b8;
            font-size: 13px;
            margin: 0;
        }
        .content {
            padding: 28px 24px;
            font-size: 15px;
            line-height: 1.7;
            color: #e2e8f0;
        }
        .content a {
            color: #38bdf8;
        }
        .footer {
            padding: 20px 24px;
            border-top: 1px solid #334155;
            font-size: 12px;
            line-height: 1.6;
            color: #94a3b8;
            text-align: center;
        }
        .footer a {
            color: #38bdf8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>ToTap Store</h1>
            <p>Top Up Game &amp; Aplikasi Premium Terpercaya</p>
        </div>
        @if(!empty($imageUrl))
            <a href="{{ $imageLink }}" style="display:block;text-decoration:none;">
                <img src="{{ $imageUrl }}" alt="{{ $broadcastSubject }}" width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;">
            </a>
        @endif
        <div class="content">
            {!! nl2br(e($broadcastBody)) !!}
        </div>
        <div class="footer">
            <p>Email ini dikirim oleh <strong>ToTap Store</strong> (totapstore.com) karena alamat email ini pernah dipakai untuk membeli atau terdaftar di ToTap Store.</p>
            <p>Tidak ingin menerima email seperti ini lagi? <a href="{{ $unsubscribeUrl }}">Berhenti berlangganan</a></p>
        </div>
    </div>
</body>
</html>
