<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header-table { width: 100%; border-bottom: 3px solid #ec4899; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { color: #db2777; font-size: 22px; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #1f242d; color: #fff; padding: 7px; font-size: 10px; text-align: left; }
        table.items td { padding: 6px 7px; border-bottom: 1px solid #e5e7eb; }
        .right { text-align: right; }
        .center { text-align: center; }
        table.totals { width: 240px; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        table.totals td { padding: 4px 6px; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">{{ $settings['store_name'] ?? 'PINK STORE' }}</div>
                <div>{{ $settings['store_tagline'] ?? "Girls' Clothing Boutique" }}</div>
                <div>{{ $settings['store_address'] ?? '' }}</div>
                <div>Ph: {{ $settings['store_phone'] ?? '' }} | GSTIN: {{ $settings['store_gst'] ?? '-' }}</div>
            </td>
            <td class="right" style="vertical-align:top;">
                <div style="font-size:15px;font-weight:bold;">TAX INVOICE</div>
                <div style="color:#db2777;font-weight:bold;">{{ $sale->invoice_no }}</div>
                <div>Date: {{ $sale->sale_date->format('d M Y, h:i A') }}</div>
                <div>Payment: {{ strtoupper($sale->payment_method) }} ({{ strtoupper($sale->payment_status) }})</div>
            </td>
        </tr>
    </table>

    <div style="margin-bottom:10px;">
        <strong>Billed To:</strong> {{ $sale->customer->name ?? 'Walk-in Customer' }}
        @if($sale->customer?->mobile) ({{ $sale->customer->mobile }}) @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Size / Color</th>
                <th class="center">Qty</th>
                <th class="right">Sale Price</th>
                <th class="right">Disc</th>
                <th class="right">Tax</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $item->product_name }}</strong></td>
                <td>{{ $item->size }} / {{ $item->color }}</td>
                <td class="center">{{ $item->quantity }}</td>
                <td class="right">Rs.{{ number_format($item->unit_price, 2) }}</td>
                <td class="right">Rs.{{ number_format($item->discount_amount, 2) }}</td>
                <td class="right">Rs.{{ number_format($item->tax_amount, 2) }}</td>
                <td class="right"><strong>Rs.{{ number_format($item->line_total, 2) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">Rs.{{ number_format($sale->subtotal, 2) }}</td></tr>
        <tr><td>Discounts</td><td class="right">-Rs.{{ number_format($sale->item_discount_total + $sale->bill_discount_amount, 2) }}</td></tr>
        <tr><td>Tax (GST)</td><td class="right">Rs.{{ number_format($sale->tax_amount, 2) }}</td></tr>
        <tr style="background:#fdf2f8;font-size:13px;"><td><strong>Grand Total</strong></td><td class="right"><strong>Rs.{{ number_format($sale->grand_total, 2) }}</strong></td></tr>
        <tr><td>Paid Amount</td><td class="right">Rs.{{ number_format($sale->paid_amount, 2) }}</td></tr>
        @if($sale->due_amount > 0)<tr><td><strong>Due Balance</strong></td><td class="right"><strong>Rs.{{ number_format($sale->due_amount, 2) }}</strong></td></tr>@endif
    </table>

    <div style="margin-top:30px;border-top:1px dashed #ccc;padding-top:10px;text-align:center;color:#666;font-size:10px;">
        {{ $settings['receipt_footer'] ?? 'Thank you for shopping at PINK STORE!' }}
    </div>
</body>
</html>
