<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Barcode Labels — PINK STORE</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f4f6;
            padding: 16px;
        }
        .toolbar {
            background: #1f242d;
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .toolbar button {
            background: #ec4899;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
        }
        .sheet {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: flex-start;
        }
        .label {
            width: {{ $labelWidth }};
            height: {{ $labelHeight }};
            background: #fff;
            border: 1px dashed #9ca3af;
            padding: 2mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .store {
            font-size: 8pt;
            font-weight: 900;
            letter-spacing: 0.08em;
            line-height: 1;
        }
        .prod {
            font-size: 6.5pt;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            line-height: 1.1;
        }
        .meta {
            font-size: 6pt;
            color: #111;
            line-height: 1.1;
        }
        .barcode-wrap svg {
            max-width: 96%;
            height: 9mm;
            display: block;
            margin: 0 auto;
        }
        .code-num {
            font-family: 'Courier New', monospace;
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            line-height: 1;
        }
        .mrp {
            font-size: 7.5pt;
            font-weight: 900;
            line-height: 1;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .label { border: none; }
            .sheet { gap: 1mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>PINK STORE</strong> — {{ count($labels) }} Barcode Label(s) Ready ({{ $labelWidth }} × {{ $labelHeight }})</div>
        <button onclick="window.print()">Print Labels</button>
    </div>

    <div class="sheet">
        @foreach($labels as $lbl)
            <div class="label">
                <div class="store">{{ $lbl['store_name'] }}</div>
                <div class="prod">{{ $lbl['product_name'] }}</div>
                <div class="meta">Size: {{ $lbl['size'] }} | Color: {{ $lbl['color'] }}</div>
                <div class="barcode-wrap">{!! $lbl['svg'] !!}</div>
                <div class="code-num">{{ $lbl['barcode'] }}</div>
                <div class="mrp">MRP: ₹{{ number_format($lbl['mrp'], 2) }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
