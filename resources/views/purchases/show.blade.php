@extends('layouts.app')
@section('title', $purchase->purchase_no)
@section('page-title', 'Purchase: ' . $purchase->purchase_no)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="ps-card p-3">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <div class="fw-bold fs-5">{{ $purchase->supplier->name ?? '—' }}</div>
                    <div class="small text-muted">Date: {{ $purchase->purchase_date->format('d M Y') }} · Ref: {{ $purchase->reference_no ?? '—' }}</div>
                    @if($purchase->notes)<div class="small text-muted mt-1">{{ $purchase->notes }}</div>@endif
                </div>
                <div class="text-end">
                    <span class="badge fs-6 bg-{{ $purchase->payment_status === 'paid' ? 'success' : ($purchase->payment_status === 'partial' ? 'warning' : 'danger') }}">
                        {{ strtoupper($purchase->payment_status) }}
                    </span>
                    <div class="small text-muted mt-1">Created by {{ $purchase->creator->name ?? 'System' }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ps-card p-3">
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Total</span><strong>₹{{ number_format($purchase->total_amount, 2) }}</strong></div>
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Paid</span><strong class="text-success">₹{{ number_format($purchase->paid_amount, 2) }}</strong></div>
            <div class="d-flex justify-content-between"><span class="fw-semibold">Due</span><strong class="text-danger fs-5">₹{{ number_format($purchase->due_amount, 2) }}</strong></div>
        </div>
    </div>
</div>

<div class="ps-card mb-4">
    <div class="ps-card-header">
        <h6 class="mb-0 fw-bold">Items &amp; Created FIFO Batches</h6>
        <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i>All Purchases</a>
    </div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Product Variant</th>
                    <th>Batch No</th>
                    <th class="text-center">Orig Qty</th>
                    <th class="text-center">Avail Qty</th>
                    <th class="text-end">Buy Rate</th>
                    <th class="text-end">Tax</th>
                    <th class="text-end">Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchase->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->variant->product->name ?? '—' }}</div>
                            <div class="small text-muted">Size {{ $item->variant->size ?? '' }} / {{ $item->variant->color ?? '' }} · {{ $item->variant->barcode ?? '' }}</div>
                        </td>
                        <td class="font-monospace small text-pink">{{ $item->batch->batch_no ?? '—' }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-center"><span class="badge bg-{{ ($item->batch->available_qty ?? 0) > 0 ? 'success' : 'secondary' }}">{{ $item->batch->available_qty ?? 0 }}</span></td>
                        <td class="text-end">₹{{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-end small text-muted">₹{{ number_format($item->tax_amount, 2) }} ({{ $item->tax_rate }}%)</td>
                        <td class="text-end fw-bold">₹{{ number_format($item->total_cost, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header"><h6 class="mb-0 fw-bold">Payment History</h6></div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead><tr><th>Date</th><th>Method</th><th>Ref</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($purchase->payments as $pay)
                            <tr>
                                <td>{{ $pay->payment_date->format('d M Y H:i') }}</td>
                                <td class="text-uppercase small fw-semibold">{{ $pay->payment_method }}</td>
                                <td class="small text-muted">{{ $pay->reference_no ?? '—' }}</td>
                                <td class="text-end fw-bold text-success">₹{{ number_format($pay->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if($purchase->due_amount > 0)
    <div class="col-lg-5">
        <div class="ps-card p-3">
            <h6 class="fw-bold mb-3">Record Supplier Payment</h6>
            <form action="{{ route('purchases.payment', $purchase) }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Amount (Max ₹{{ number_format($purchase->due_amount, 2) }})</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $purchase->due_amount }}" name="amount" value="{{ $purchase->due_amount }}" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                        </select>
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
