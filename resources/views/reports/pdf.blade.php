<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportData['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; }
        .head { border-bottom: 2px solid #ec4899; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 16px; font-weight: bold; color: #db2777; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1f242d; color: #fff; padding: 5px 6px; text-align: left; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #e5e7eb; }
        .summary { margin-top: 8px; padding: 6px; background: #fdf2f8; border: 1px solid #fbcfe8; }
    </style>
</head>
<body>
    <div class="head">
        <div class="brand">{{ $settings['store_name'] ?? 'PINK STORE' }} — {{ $reportData['title'] }}</div>
        <div>Period: {{ $from }} to {{ $to }} | Generated: {{ now()->format('d M Y H:i') }}</div>
    </div>

    @if(!empty($reportData['summary']))
    <div class="summary">
        @foreach($reportData['summary'] as $k => $v)
            <strong>{{ $k }}:</strong> {{ $v }} &nbsp;&nbsp;|&nbsp;&nbsp;
        @endforeach
    </div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach($reportData['headers'] as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
