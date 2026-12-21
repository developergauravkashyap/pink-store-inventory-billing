@extends('layouts.app')
@section('title', $customer->name)
@section('page-title', 'Customer Profile: ' . $customer->name)

@section('content')
<div class="ps-card p-3 mb-3 d-flex justify-content-between flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">{{ $customer->name }}</h5>
        <div class="small text-muted">Mobile: {{ $customer->mobile ?? '—' }} · Email: {{ $customer->email ?? '—' }} · {{ $customer->address ?? '' }}</div>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-sm btn-light align-self-center">Back</a>
</div>

<div class="ps-card">
    <div class="ps-card-header"><h6 class="mb-0 fw-bold">Purchase History</h6></div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead><tr><th>Invoice No</th><th>Date</th><th>Method</th><th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($sales as $s)
                    <tr>
                        <td><a href="{{ route('sales.show', $s) }}" class="fw-semibold text-pink text-decoration-none">{{ $s->invoice_no }}</a></td>
                        <td class="small">{{ $s->sale_date->format('d M Y H:i') }}</td>
                        <td class="text-uppercase small">{{ $s->payment_method }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($s->grand_total, 2) }}</td>
                        <td class="text-end text-danger">₹{{ number_format($s->due_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $s->payment_status === 'paid' ? 'success' : ($s->payment_status === 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($s->payment_status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sales->hasPages())
        <div class="p-3 border-top">{{ $sales->links() }}</div>
    @endif
</div>
@endsection
