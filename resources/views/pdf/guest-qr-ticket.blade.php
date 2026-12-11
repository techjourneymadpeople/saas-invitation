<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tiket QR - {{ $guest->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            text-align: center;
            padding: 24px;
        }
        .card {
            border: 2px solid #cbd5e1;
            border-radius: 16px;
            padding: 28px 20px;
            max-width: 360px;
            margin: 0 auto;
        }
        .event-name {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 6px;
        }
        .guest-name {
            font-size: 20px;
            font-weight: bold;
            margin: 12px 0 4px;
        }
        .meta {
            font-size: 12px;
            color: #475569;
            margin: 2px 0;
        }
        .qr-box {
            margin: 18px auto;
        }
        .code {
            font-family: monospace;
            font-size: 11px;
            color: #64748b;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="card">
        <p class="event-name">{{ $event->name }}</p>
        <p class="meta">Tiket Masuk Tamu Undangan</p>

        <div class="qr-box">
            <img src="data:image/svg+xml;base64,{{ $svgBase64 }}" alt="QR Tiket" width="220" height="220">
        </div>

        <p class="guest-name">{{ $guest->name }}</p>
        <p class="meta">Kategori: {{ $guest->category?->name ?? 'Umum' }} &bull; {{ $guest->pax }} Pax</p>
        <p class="code">Kode: {{ $guest->code }}</p>
    </div>
</body>
</html>
