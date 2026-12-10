<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Tamu - {{ $event->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        p.meta { font-size: 10px; color: #64748b; margin-top: 0; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Daftar Tamu: {{ $event->name }}</h1>
    <p class="meta">Total tamu: {{ $guests->count() }} &bull; Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Telepon</th>
                <th>Email</th>
                <th>Pax</th>
                <th>Status</th>
                <th>Kode</th>
                <th>Link Personal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($guests as $index => $guest)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $guest->name }}</td>
                    <td>{{ $guest->category?->name ?? '-' }}</td>
                    <td>{{ $guest->phone ?? '-' }}</td>
                    <td>{{ $guest->email ?? '-' }}</td>
                    <td>{{ $guest->pax }}</td>
                    <td>{{ $guest->invite_status->label() }}</td>
                    <td>{{ $guest->code }}</td>
                    <td>{{ $guest->personalLink($invitationSlug) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
