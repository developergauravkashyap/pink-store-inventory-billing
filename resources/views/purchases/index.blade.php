@extends('layouts.app')
@section('title', 'Purchases')
@section('page-title', 'Purchase Management')

@section('content')
<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Purchase No or Ref...">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Supplier</label>
            <select name="supplier_id" class="form-select">
                <option value="">All Suppliers</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Payment Status</label>
            <select name="payment_status" class="form-select">
                <option value="">All</option>
                <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="partial" {{ $status === 'partial' ? 'selected' : '' }}>Partial</option>
                <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-charcoal flex-fill"><i class="bi bi-filter me-1"></i> Filter</button>
            <a href="{{ route('purchases.create') }}" class="btn btn-pink flex-fill"><i class="bi bi-plus-lg me-1"></i> New Purchase</a>
        </div>
    </form>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Purchase No</th>
                    <th>Supplier</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Due</th>
                    <th>Status</th>
                    <th class="text-end">View</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                    <tr>
                        <td>{{ $p->purchase_date->format('d M Y') }}</td>
                        <td><a href="{{ route('purchases.show', $p) }}" class="fw-semibold text-pink text-decoration-none">{{ $p->purchase_no }}</a></td>
                        <td>{{ $p->supplier->name ?? '—' }}</td>
                        <td class="text-center">{{ $p->items_count }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($p->total_amount, 2) }}</td>
                        <td class="text-end text-success">₹{{ number_format($p->paid_amount, 2) }}</td>
                        <td class="text-end {{ $p->due_amount > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">₹{{ number_format($p->due_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $p->payment_status === 'paid' ? 'success' : ($p->payment_status === 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($p->payment_status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('purchases.show', $p) }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No purchases found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($purchases->hasPages())
        <div class="p-3 border-top">{{ $purchases->links() }}</div>
    @endif
</div>
@endsection
