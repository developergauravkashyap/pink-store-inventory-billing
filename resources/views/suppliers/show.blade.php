@extends('layouts.app')
@section('title', $supplier->name)
@section('page-title', 'Supplier Ledger: ' . $supplier->name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Total Purchased</div>
                <div class="fs-4 fw-bold">₹{{ number_format($supplier->total_purchased, 2) }}</div>
            </div>
            <div class="ps-stat-icon ps-stat-dark"><i class="bi bi-cart-check"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Total Paid</div>
                <div class="fs-4 fw-bold text-success">₹{{ number_format($supplier->total_paid, 2) }}</div>
            </div>
            <div class="ps-stat-icon ps-stat-green"><i class="bi bi-check2-circle"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Outstanding Balance</div>
                <div class="fs-4 fw-bold text-danger">₹{{ number_format($supplier->outstanding_balance, 2) }}</div>
            </div>
            <div class="ps-stat-icon ps-stat-red"><i class="bi bi-wallet2"></i></div>
        </div>
    </div>
</div>

<div class="ps-card">
    <div class="ps-card-header">
        <div>
            <h6 class="mb-0 fw-bold">Purchase History</h6>
            <div class="small text-muted">GST: {{ $supplier->gst_number ?? '—' }} · Mobile: {{ $supplier->mobile ?? '—' }} · {{ $supplier->address ?? '' }}</div>
        </div>
        <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-pink"><i class="bi bi-plus-lg me-1"></i>New Purchase</a>
    </div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Purchase No</th>
                    <th>Ref No</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                    <tr>
                        <td>{{ $p->purchase_date->format('d M Y') }}</td>
                        <td><a href="{{ route('purchases.show', $p) }}" class="fw-semibold text-pink text-decoration-none">{{ $p->purchase_no }}</a></td>
                        <td class="small text-muted">{{ $p->reference_no ?? '—' }}</td>
                        <td class="text-center">{{ $p->items_count }}</td>
                        <td class="text-end fw-semibold">₹{{ number_format($p->total_amount, 2) }}</td>
                        <td class="text-end text-success">₹{{ number_format($p->paid_amount, 2) }}</td>
                        <td class="text-end text-danger">₹{{ number_format($p->due_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $p->payment_status === 'paid' ? 'success' : ($p->payment_status === 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($p->payment_status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No purchases from this supplier yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($purchases->hasPages())
        <div class="p-3 border-top">{{ $purchases->links() }}</div>
    @endif
</div>
@endsection
