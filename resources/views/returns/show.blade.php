@extends('layouts.app')
@section('title', $salesReturn->return_no)
@section('page-title', 'Return Receipt: ' . $salesReturn->return_no)

@section('content')
<div class="ps-card p-3 mb-3 d-flex justify-content-between flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">{{ $salesReturn->return_no }}</h5>
        <div class="small text-muted">
            Original Invoice: <a href="{{ route('sales.show', $salesReturn->sale_id) }}" class="text-pink fw-semibold">{{ $salesReturn->sale->invoice_no ?? '—' }}</a> ·
            Date: {{ $salesReturn->return_date->format('d M Y H:i') }} ·
            Type: <strong>{{ strtoupper($salesReturn->return_type) }}</strong> ({{ strtoupper($salesReturn->refund_method) }})
        </div>
        @if($salesReturn->reason)<div class="small mt-1">Reason: {{ $salesReturn->reason }}</div>@endif
    </div>
    <div class="text-end">
        <div class="small text-muted">Total Refund</div>
        <div class="fs-4 fw-bold text-danger">₹{{ number_format($salesReturn->total_refund_amount, 2) }}</div>
    </div>
</div>

<div class="ps-card">
    <div class="ps-card-header"><h6 class="mb-0 fw-bold">Returned Items</h6><a href="{{ route('returns.index') }}" class="btn btn-sm btn-light">All Returns</a></div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Product Variant</th>
                    <th class="text-center">Qty</th>
                    <th>Condition</th>
                    <th>Restored Batch</th>
                    <th class="text-end">Unit Refund</th>
                    <th class="text-end">Total Refund</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesReturn->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->variant->product->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $item->variant->size ?? '' }} / {{ $item->variant->color ?? '' }}</div>
                        </td>
                        <td class="text-center fw-bold">{{ $item->quantity }}</td>
                        <td>
                            <span class="badge bg-{{ $item->condition === 'sellable' ? 'success' : 'danger' }}">
                                {{ $item->condition === 'sellable' ? 'Sellable (Restored)' : 'Damaged (Not Restocked)' }}
                            </span>
                        </td>
                        <td class="font-monospace small">{{ $item->restoredBatch->batch_no ?? '—' }}</td>
                        <td class="text-end">₹{{ number_format($item->unit_refund_price, 2) }}</td>
                        <td class="text-end fw-bold text-danger">₹{{ number_format($item->line_refund_amount, 2) }}</td>
                        <td class="small text-muted">{{ $item->reason ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
