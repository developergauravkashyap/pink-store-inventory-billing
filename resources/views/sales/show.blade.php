@extends('layouts.app')
@section('title', $sale->invoice_no)
@section('page-title', 'Invoice: ' . $sale->invoice_no)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i>Back to Sales</a>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '58mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer me-1"></i>58mm</a>
        <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank" class="btn btn-sm btn-charcoal"><i class="bi bi-printer-fill me-1"></i>80mm Receipt</a>
        <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-file-text me-1"></i>A4 Print</a>
        <a href="{{ route('sales.pdf', $sale) }}" class="btn btn-sm btn-pink"><i class="bi bi-file-pdf me-1"></i>Download PDF</a>
        @if($sale->status !== 'returned')
            <a href="{{ route('returns.create', ['invoice_no' => $sale->invoice_no]) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-return-left me-1"></i>Return / Exchange</a>
        @endif
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="ps-card p-3">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1">{{ $sale->invoice_no }}</h5>
                    <div class="small text-muted">{{ $sale->sale_date->format('d M Y, h:i A') }} · Cashier: {{ $sale->creator->name ?? '—' }}</div>
                    <div class="small mt-1">Customer: <strong>{{ $sale->customer->name ?? 'Walk-in Customer' }}</strong> {{ $sale->customer?->mobile ? '('.$sale->customer->mobile.')' : '' }}</div>
                </div>
                <div class="text-end">
                    <span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'danger') }} fs-6">{{ strtoupper($sale->payment_status) }}</span>
                    <div class="small text-muted text-uppercase mt-1">Method: {{ $sale->payment_method }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ps-card p-3">
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Grand Total</span><strong>₹{{ number_format($sale->grand_total, 2) }}</strong></div>
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Paid</span><strong class="text-success">₹{{ number_format($sale->paid_amount, 2) }}</strong></div>
            <div class="d-flex justify-content-between"><span class="fw-semibold">Due</span><strong class="text-danger fs-5">₹{{ number_format($sale->due_amount, 2) }}</strong></div>
            @if(auth()->user()->isAdmin())
                @php
                    $adminNetRev = max(0, (float) $sale->subtotal - (float) $sale->item_discount_total - (float) $sale->bill_discount_amount);
                    $adminFifoCost = (float) $sale->items->sum('total_cost');
                    $adminProfit = $adminNetRev - $adminFifoCost;
                    $adminMargin = $adminNetRev > 0 ? ($adminProfit / $adminNetRev) * 100 : 0;
                @endphp
                <div class="border-top mt-2 pt-2">
                    <div class="d-flex justify-content-between small mb-1"><span class="text-muted">FIFO Purchase Cost</span><strong class="text-dark">₹{{ number_format($adminFifoCost, 2) }}</strong></div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Est. Profit ({{ number_format($adminMargin, 1) }}%)</span>
                        <strong class="{{ $adminProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ $adminProfit >= 0 ? '₹' : '-₹' }}{{ number_format(abs($adminProfit), 2) }}</strong>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="ps-card mb-3">
    <div class="ps-card-header"><h6 class="mb-0 fw-bold">Invoice Items</h6></div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-center">Returned</th>
                    <th class="text-end">Unit Price</th>
                    <th class="text-end">Discount</th>
                    <th class="text-end">Tax</th>
                    <th class="text-end">Line Total</th>
                    @if(auth()->user()->isAdmin())
                        <th class="text-end">FIFO Cost</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->product_name }}</div>
                            <div class="small text-muted">Size {{ $item->size }} / {{ $item->color }} · {{ $item->barcode }}</div>
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-center">{{ $item->returned_qty > 0 ? $item->returned_qty : '—' }}</td>
                        <td class="text-end">₹{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end text-danger">₹{{ number_format($item->discount_amount, 2) }}</td>
                        <td class="text-end small">₹{{ number_format($item->tax_amount, 2) }} ({{ $item->tax_rate }}%)</td>
                        <td class="text-end fw-bold">₹{{ number_format($item->line_total, 2) }}</td>
                        @if(auth()->user()->isAdmin())
                            <td class="text-end small">
                                <span class="fw-semibold">₹{{ number_format($item->total_cost, 2) }}</span>
                                @foreach($item->costs as $c)
                                    <div class="text-muted" style="font-size:0.7rem;">{{ $c->quantity }}×₹{{ number_format($c->unit_cost, 2) }} ({{ $c->batch->batch_no ?? '' }})</div>
                                @endforeach
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-end text-muted">Subtotal</td><td class="text-end fw-semibold">₹{{ number_format($sale->subtotal, 2) }}</td>@if(auth()->user()->isAdmin())<td></td>@endif</tr>
                <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-end text-muted">Total Discount</td><td class="text-end text-danger">-₹{{ number_format($sale->item_discount_total + $sale->bill_discount_amount, 2) }}</td>@if(auth()->user()->isAdmin())<td></td>@endif</tr>
                <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-end text-muted">Tax (GST)</td><td class="text-end">₹{{ number_format($sale->tax_amount, 2) }}</td>@if(auth()->user()->isAdmin())<td></td>@endif</tr>
                <tr class="table-light"><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-end fw-bold fs-5">Grand Total</td><td class="text-end fw-bold fs-5 text-pink">₹{{ number_format($sale->grand_total, 2) }}</td>@if(auth()->user()->isAdmin())<td class="text-end fw-bold text-dark">₹{{ number_format($sale->items->sum('total_cost'), 2) }}</td>@endif</tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header"><h6 class="mb-0 fw-bold">Payments</h6></div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead><tr><th>Date</th><th>Method</th><th>Ref</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($sale->payments as $p)
                            <tr>
                                <td>{{ $p->payment_date->format('d M Y H:i') }}</td>
                                <td class="text-uppercase small fw-semibold">{{ $p->payment_method }}</td>
                                <td class="small text-muted">{{ $p->reference_no ?? '—' }}</td>
                                <td class="text-end fw-bold text-success">₹{{ number_format($p->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if($sale->due_amount > 0)
    <div class="col-lg-5">
        <div class="ps-card p-3">
            <h6 class="fw-bold mb-3">Collect Balance Payment</h6>
            <form action="{{ route('sales.payment', $sale) }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Amount (Max ₹{{ number_format($sale->due_amount, 2) }})</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $sale->due_amount }}" name="amount" value="{{ $sale->due_amount }}" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Method</label>
                        <select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ref No</label>
                        <input type="text" name="reference_no" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-pink w-100 mt-2">Record Payment</button>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
