@extends('layouts.app')
@section('title', 'Sales')
@section('page-title', 'Sales & Invoice History')

@section('content')
<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Invoice, customer, mobile...">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Payment</label>
            <select name="payment_status" class="form-select">
                <option value="">All Status</option>
                <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="partial" {{ $paymentStatus === 'partial' ? 'selected' : '' }}>Partial</option>
                <option value="unpaid" {{ $paymentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Method</label>
            <select name="payment_method" class="form-select">
                <option value="">All</option>
                <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Cash</option>
                <option value="upi" {{ $paymentMethod === 'upi' ? 'selected' : '' }}>UPI</option>
                <option value="card" {{ $paymentMethod === 'card' ? 'selected' : '' }}>Card</option>
                <option value="split" {{ $paymentMethod === 'split' ? 'selected' : '' }}>Split</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" name="to" value="{{ $to }}" class="form-control">
        </div>
        <div class="col-md-1">
            <button class="btn btn-charcoal w-100"><i class="bi bi-filter"></i></button>
        </div>
    </form>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Date / Time</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Due</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-pink text-decoration-none">{{ $sale->invoice_no }}</a></td>
                        <td class="small">{{ $sale->sale_date->format('d M Y H:i') }}</td>
                        <td>{{ $sale->customer->name ?? 'Walk-in Customer' }}</td>
                        <td><span class="badge bg-light text-dark text-uppercase">{{ $sale->payment_method }}</span></td>
                        <td class="text-end fw-bold">₹{{ number_format($sale->grand_total, 2) }}</td>
                        <td class="text-end {{ $sale->due_amount > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">₹{{ number_format($sale->due_amount, 2) }}</td>
                        <td>
                            <span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($sale->payment_status) }}</span>
                            @if($sale->status !== 'completed')
                                <span class="badge bg-info text-dark ms-1">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Thermal Print"><i class="bi bi-printer"></i></a>
                            <a href="{{ route('sales.pdf', $sale) }}" class="btn btn-sm btn-outline-pink" title="PDF"><i class="bi bi-file-pdf"></i></a>
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No sales found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sales->hasPages())
        <div class="p-3 border-top">{{ $sales->links() }}</div>
    @endif
</div>
@endsection
