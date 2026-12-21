@extends('layouts.app')
@section('title', 'Sales Returns')
@section('page-title', 'Sales Returns & Exchanges')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Return No or Invoice No...">
        <button class="btn btn-charcoal"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('returns.create') }}" class="btn btn-pink"><i class="bi bi-arrow-return-left me-1"></i> New Return / Exchange</a>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Return No</th>
                    <th>Invoice No</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Method</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Refund Amt</th>
                    <th class="text-end">View</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returns as $r)
                    <tr>
                        <td><a href="{{ route('returns.show', $r) }}" class="fw-semibold text-pink text-decoration-none">{{ $r->return_no }}</a></td>
                        <td><a href="{{ route('sales.show', $r->sale_id) }}" class="text-dark text-decoration-none">{{ $r->sale->invoice_no ?? '—' }}</a></td>
                        <td class="small">{{ $r->return_date->format('d M Y H:i') }}</td>
                        <td><span class="badge bg-{{ $r->return_type === 'exchange' ? 'info text-dark' : 'warning text-dark' }}">{{ ucfirst($r->return_type) }}</span></td>
                        <td class="text-uppercase small">{{ $r->refund_method }}</td>
                        <td class="text-center">{{ $r->items_count }}</td>
                        <td class="text-end fw-bold text-danger">₹{{ number_format($r->total_refund_amount, 2) }}</td>
                        <td class="text-end"><a href="{{ route('returns.show', $r) }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No sales returns recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($returns->hasPages())
        <div class="p-3 border-top">{{ $returns->links() }}</div>
    @endif
</div>
@endsection
