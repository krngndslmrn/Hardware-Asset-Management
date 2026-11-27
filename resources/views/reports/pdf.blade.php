<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { color: #14213d; font-size: 20px; margin: 0 0 6px; }
        p { color: #64748b; margin: 0 0 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; color: #334155; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>
        Generated {{ now()->format('Y-m-d H:i') }}
        @if (isset($filters['start_date']) || isset($filters['end_date']))
            · Date range: {{ $filters['start_date'] ?? 'Any' }} to {{ $filters['end_date'] ?? 'Any' }}
        @endif
    </p>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">No records match these dates.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
