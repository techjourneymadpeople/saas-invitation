<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1e293b;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #0f172a;
        }
        .meta {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .meta td {
            vertical-align: top;
            padding: 4px 0;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .table th, .table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        .table th {
            background: #f1f5f9;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-right {
            text-align: right;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            background: #e2e8f0;
        }
        .footer {
            margin-top: 32px;
            font-size: 10px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE PEMBAYARAN</h1>
        <p style="margin: 4px 0 0; color: #475569;">{{ config('app.name') }}</p>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <strong>Ditagihkan Kepada:</strong><br>
                {{ $order->tenant?->name ?? '-' }}<br>
                @if ($order->user)
                    {{ $order->user->name }} ({{ $order->user->email }})
                @endif
            </td>
            <td style="width: 45%;" class="text-right">
                <strong>No. Invoice:</strong> {{ $order->order_number }}<br>
                <strong>Tanggal:</strong> {{ $order->created_at?->format('d M Y H:i') }}<br>
                <strong>Status:</strong> <span class="badge">{{ $order->status->label() }}</span>
            </td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Deskripsi Paket</th>
                <th>Durasi</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $order->plan?->name ?? 'Paket Langganan' }}</td>
                <td>{{ $order->plan?->duration_days ?? 30 }} hari</td>
                <td class="text-right">Rp {{ number_format($order->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="2" class="text-right"><strong>Total</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($order->amount, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    @if ($order->paid_at)
        <p style="margin-top: 14px;">
            <strong>Dibayar Pada:</strong> {{ $order->paid_at->format('d M Y H:i') }}
        </p>
    @endif

    <div class="footer">
        Dokumen ini dibuat secara otomatis oleh sistem {{ config('app.name') }} dan sah tanpa tanda tangan basah.
    </div>
</body>
</html>
