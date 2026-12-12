<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berhenti Berlangganan - ToTap Store</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #0b1120;
            color: #e2e8f0;
            margin: 0;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 90vh;
        }
        .card {
            max-width: 480px;
            width: 100%;
            background-color: #1e293b;
            border-radius: 16px;
            border: 1px solid #334155;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            padding: 32px 28px;
            text-align: center;
        }
        h1 { color: #ffffff; font-size: 20px; margin: 0 0 12px 0; }
        p { color: #cbd5e1; font-size: 14px; line-height: 1.7; margin: 0 0 16px 0; }
        .email { color: #38bdf8; font-weight: 700; word-break: break-all; }
        button {
            background-color: #dc2626;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background-color: #b91c1c; }
        a.home { color: #38bdf8; font-size: 14px; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        @if($done)
            <h1>Sudah Berhenti Berlangganan</h1>
            <p>Alamat <span class="email">{{ $email }}</span> tidak akan menerima email pengumuman dan promo dari ToTap Store lagi.</p>
            <p>Email penting terkait pesananmu tetap akan dikirim seperti biasa.</p>
            <a class="home" href="{{ url('/') }}">Kembali ke ToTap Store</a>
        @else
            <h1>Berhenti Berlangganan?</h1>
            <p>Alamat <span class="email">{{ $email }}</span> akan berhenti menerima email pengumuman dan promo dari ToTap Store.</p>
            <p>Email penting terkait pesananmu tetap akan dikirim seperti biasa.</p>
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit">Ya, Berhenti Berlangganan</button>
            </form>
        @endif
    </div>
</body>
</html>
