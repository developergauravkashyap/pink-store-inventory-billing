@extends('layouts.app')
@section('title', 'Stock Movements')
@section('page-title', 'Stock Movement History')

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-grid me-1"></i>Current Stock</a>
    <a href="{{ route('inventory.batches') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-layers me-1"></i>FIFO Batches</a>
    <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-pink"><i class="bi bi-clock-history me-1"></i>Stock Movements</a>
    <a href="{{ route('inventory.adjust') }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-sliders me-1"></i>Stock Adjustment</a>
</div>

<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Variant</label>
            <select name="variant_id" class="form-select">
                <option value="">All Variants</option>
                @foreach($variants as $v)
                    <option value="{{ $v->id }}" {{ $variantId == $v->id ? 'selected' : '' }}>
                        {{ $v->product->name ?? '' }} — {{ $v->size }} / {{ $v->color }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Type</label>
            <select name="movement_type" class="form-select">
                <option value="">All Types</option>
                <option value="purchase_in" {{ $type === 'purchase_in' ? 'selected' : '' }}>Purchase In</option>
                <option value="opening_in" {{ $type === 'opening_in' ? 'selected' : '' }}>Opening Stock</option>
                <option value="sale_out" {{ $type === 'sale_out' ? 'selected' : '' }}>Sale Out</option>
                <option value="return_in" {{ $type === 'return_in' ? 'selected' : '' }}>Return (Sellable)</option>
                <option value="damaged_return" {{ $type === 'damaged_return' ? 'selected' : '' }}>Return (Damaged)</option>
                <option value="damage_out" {{ $type === 'damage_out' ? 'selected' : '' }}>Damaged Stock</option>
                <option value="adjustment_in" {{ $type === 'adjustment_in' ? 'selected' : '' }}>Adjustment (+)</option>
                <option value="adjustment_out" {{ $type === 'adjustment_out' ? 'selected' : '' }}>Adjustment (-)</option>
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
        <div class="col-md-2">
            <button class="btn btn-charcoal w-100">Filter</button>
        </div>
    </form>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Date / Time</th>
                    <th>Variant</th>
                    <th>Batch</th>
                    <th>Movement Type</th>
                    <th class="text-center">Change</th>
                    <th class="text-center">Before → After</th>
                    <th class="text-end">Unit Cost</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td class="small text-nowrap">{{ $m->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $m->variant->product->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $m->variant->size ?? '' }} / {{ $m->variant->color ?? '' }}</div>
                        </td>
                        <td class="font-monospace small">{{ $m->batch->batch_no ?? '—' }}</td>
                        <td>
                            @php
                                $badge = match($m->movement_type) {
                                    'purchase_in', 'opening_in', 'adjustment_in' => 'success',
                                    'return_in' => 'info',
                                    'sale_out' => 'primary',
                                    'damaged_return', 'damage_out' => 'danger',
                                    default => 'warning'
                                };
                            @endphp
                            <span class="badge bg-{{ $badge }}">{{ $m->type_label }}</span>
                        </td>
                        <td class="text-center fw-bold {{ $m->qty_change > 0 ? 'text-success' : ($m->qty_change < 0 ? 'text-danger' : 'text-muted') }}">
                            {{ $m->qty_change > 0 ? '+' . $m->qty_change : $m->qty_change }}
                        </td>
                        <td class="text-center small text-muted">{{ $m->qty_before }} → <strong class="text-dark">{{ $m->qty_after }}</strong></td>
                        <td class="text-end small">₹{{ number_format($m->unit_cost, 2) }}</td>
                        <td class="small text-muted">{{ $m->notes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No movements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($movements->hasPages())
        <div class="p-3 border-top">{{ $movements->links() }}</div>
    @endif
</div>
@endsection
