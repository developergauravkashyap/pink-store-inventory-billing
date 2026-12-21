<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1f2937; margin: 0; padding: 24px; background: #f3f4f6; }
        .page { max-width: 210mm; margin: 0 auto; background: #fff; padding: 28px 32px; box-shadow: 0 6px 24px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; border-bottom: 3px solid #ec4899; padding-bottom: 16px; margin-bottom: 18px; }
        .brand { color: #db2777; font-size: 26px; font-weight: 900; letter-spacing: 0.04em; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: #1f242d; color: #fff; padding: 9px 10px; font-size: 12px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; font-size: 13px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .totals { width: 300px; margin-left: auto; margin-top: 16px; }
        .toolbar { max-width: 210mm; margin: 0 auto 12px; text-align: right; }
        .toolbar button { background: #ec4899; color: #fff; border: none; padding: 8px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .page { box-shadow: none; padding: 10px; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Print A4 Invoice</button></div>
    <div class="page">
        <div class="header">
            <div>
                <div class="brand">{{ $settings['store_name'] ?? 'PINK STORE' }}</div>
                <div style="font-size:12px;color:#4b5563;">{{ $settings['store_tagline'] ?? "Girls' Clothing Boutique" }}</div>
                <div style="font-size:12px;color:#4b5563;margin-top:4px;">{{ $settings['store_address'] ?? '' }}</div>
                <div style="font-size:12px;color:#4b5563;">Ph: {{ $settings['store_phone'] ?? '' }} | GSTIN: {{ $settings['store_gst'] ?? '—' }}</div>
            </div>
            <div class="right">
                <div style="font-size:18px;font-weight:bold;">TAX INVOICE</div>
                <div style="font-size:14px;color:#db2777;font-weight:bold;">{{ $sale->invoice_no }}</div>
                <div style="font-size:12px;color:#4b5563;">Date: {{ $sale->sale_date->format('d M Y, h:i A') }}</div>
                <div style="font-size:12px;color:#4b5563;">Payment: {{ strtoupper($sale->payment_method) }} ({{ strtoupper($sale->payment_status) }})</div>
            </div>
        </div>

        <div style="margin-bottom:14px;font-size:13px;">
            <strong>Billed To:</strong> {{ $sale->customer->name ?? 'Walk-in Customer' }}
            @if($sale->customer?->mobile) · {{ $sale->customer->mobile }} @endif
            @if($sale->customer?->address) <br><span style="color:#6b7280;">{{ $sale->customer->address }}</span> @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Size / Color</th>
                    <th class="center">Qty</th>
                    <th class="right">Unit Price</th>
                    <th class="right">Discount</th>
                    <th class="right">Tax</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->product_name }}</strong><br><small style="color:#6b7280;">{{ $item->barcode }}</small></td>
                    <td>{{ $item->size }} / {{ $item->color }}</td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">₹{{ number_format($item->unit_price, 2) }}</td>
                    <td class="right">₹{{ number_format($item->discount_amount, 2) }}</td>
                    <td class="right">₹{{ number_format($item->tax_amount, 2) }}</td>
                    <td class="right"><strong>₹{{ number_format($item->line_total, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="right">₹{{ number_format($sale->subtotal, 2) }}</td></tr>
            <tr><td>Discounts</td><td class="right">-₹{{ number_format($sale->item_discount_total + $sale->bill_discount_amount, 2) }}</td></tr>
            <tr><td>Tax (GST)</td><td class="right">₹{{ number_format($sale->tax_amount, 2) }}</td></tr>
            <tr style="background:#fdf2f8;font-size:16px;"><td><strong>Grand Total</strong></td><td class="right"><strong style="color:#db2777;">₹{{ number_format($sale->grand_total, 2) }}</strong></td></tr>
            <tr><td>Paid Amount</td><td class="right">₹{{ number_format($sale->paid_amount, 2) }}</td></tr>
            @if($sale->due_amount > 0)<tr><td><strong>Due Balance</strong></td><td class="right" style="color:#b91c1c;"><strong>₹{{ number_format($sale->due_amount, 2) }}</strong></td></tr>@endif
        </table>

        <div style="margin-top:36px;padding-top:14px;border-top:1px dashed #d1d5db;text-align:center;font-size:12px;color:#6b7280;">
            {{ $settings['receipt_footer'] ?? 'Thank you for shopping at PINK STORE!' }}
        </div>
    </div>
</body>
</html>
