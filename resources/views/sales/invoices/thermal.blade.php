<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $sale->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Courier New', monospace;
            font-size: {{ $format === '58mm' ? '10px' : '11.5px' }};
            color: #000;
            background: #f3f4f6;
            padding: 16px;
        }
        .receipt {
            width: {{ $format === '58mm' ? '58mm' : '80mm' }};
            margin: 0 auto;
            background: #fff;
            padding: 4mm;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .hr { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 0; vertical-align: top; }
        .toolbar { text-align: center; margin-bottom: 12px; }
        .toolbar button {
            background: #ec4899; color: #fff; border: none; padding: 7px 18px; border-radius: 6px; font-weight: bold; cursor: pointer;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .receipt { box-shadow: none; width: {{ $format }}; padding: 2mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">Print {{ $format }} Thermal Receipt</button>
    </div>
    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size:{{ $format === '58mm' ? '14px' : '16px' }};">{{ $settings['store_name'] ?? 'PINK STORE' }}</div>
            @if(!empty($settings['store_tagline']))<div>{{ $settings['store_tagline'] }}</div>@endif
            @if(!empty($settings['store_address']))<div>{{ $settings['store_address'] }}</div>@endif
            @if(!empty($settings['store_phone']))<div>Ph: {{ $settings['store_phone'] }}</div>@endif
            @if(!empty($settings['store_gst']))<div>GSTIN: {{ $settings['store_gst'] }}</div>@endif
        </div>
        <div class="hr"></div>
        <div>Inv: <span class="bold">{{ $sale->invoice_no }}</span></div>
        <div>Date: {{ $sale->sale_date->format('d/m/Y h:i A') }}</div>
        <div>Customer: {{ $sale->customer->name ?? 'Walk-in' }}</div>
        <div>Pay: {{ strtoupper($sale->payment_method) }} ({{ strtoupper($sale->payment_status) }})</div>
        <div class="hr"></div>
        <table>
            <thead>
                <tr class="bold">
                    <td align="left">Item</td>
                    <td align="center">Qty</td>
                    <td align="right">Rate</td>
                    <td align="right">Amt</td>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}<br>
                        <small>{{ $item->size }}/{{ $item->color }}</small>
                        @if($item->discount_amount > 0)<br><small>Disc: -₹{{ number_format($item->discount_amount, 2) }}</small>@endif
                    </td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->unit_price, 0) }}</td>
                    <td class="right">{{ number_format($item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="hr"></div>
        <table>
            <tr><td>Subtotal</td><td class="right">₹{{ number_format($sale->subtotal, 2) }}</td></tr>
            @if(($sale->item_discount_total + $sale->bill_discount_amount) > 0)
            <tr><td>Discount</td><td class="right">-₹{{ number_format($sale->item_discount_total + $sale->bill_discount_amount, 2) }}</td></tr>
            @endif
            @if($sale->tax_amount > 0)
            <tr><td>Tax (GST)</td><td class="right">₹{{ number_format($sale->tax_amount, 2) }}</td></tr>
            @endif
            <tr class="bold" style="font-size:1.15em;"><td>TOTAL</td><td class="right">₹{{ number_format($sale->grand_total, 2) }}</td></tr>
            <tr><td>Paid</td><td class="right">₹{{ number_format($sale->paid_amount, 2) }}</td></tr>
            @if($sale->change_amount > 0)<tr><td>Change</td><td class="right">₹{{ number_format($sale->change_amount, 2) }}</td></tr>@endif
            @if($sale->due_amount > 0)<tr><td class="bold">Due</td><td class="right bold">₹{{ number_format($sale->due_amount, 2) }}</td></tr>@endif
        </table>
        <div class="hr"></div>
        <div class="center" style="font-size:0.9em;margin-top:4px;">
            {{ $settings['receipt_footer'] ?? 'Thank you for shopping at PINK STORE!' }}
        </div>
    </div>
</body>
</html>
