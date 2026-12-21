@extends('layouts.app')
@section('title', 'FIFO Batches')
@section('page-title', 'Batch-Wise Stock (FIFO Queue)')

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-grid me-1"></i>Current Stock</a>
    <a href="{{ route('inventory.batches') }}" class="btn btn-sm btn-pink"><i class="bi bi-layers me-1"></i>FIFO Batches</a>
    <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-clock-history me-1"></i>Stock Movements</a>
    <a href="{{ route('inventory.adjust') }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-sliders me-1"></i>Stock Adjustment</a>
</div>

<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Product Variant</label>
            <select name="variant_id" class="form-select">
                <option value="">All Variants</option>
                @foreach($variants as $v)
                    <option value="{{ $v->id }}" {{ $variantId == $v->id ? 'selected' : '' }}>
                        {{ $v->product->name ?? '' }} — {{ $v->size }} / {{ $v->color }} ({{ $v->barcode }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" name="show_empty" value="1" id="showEmpty" {{ $showEmpty ? 'checked' : '' }}>
                <label class="form-check-label small" for="showEmpty">Include depleted batches (qty 0)</label>
            </div>
        </div>
        <div class="col-md-3">
            <button class="btn btn-charcoal w-100">Filter Batches</button>
        </div>
    </form>
</div>

<div class="alert alert-light border small mb-3">
    <i class="bi bi-info-circle-fill text-pink me-1"></i>
    Batches are listed in exact <strong>FIFO consumption order</strong> (oldest purchase date &amp; batch ID deducted first on every POS sale).
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Batch No</th>
                    <th>Purchase Date</th>
                    <th>Variant</th>
                    <th>Source / Ref</th>
                    <th class="text-end">Buy Rate</th>
                    <th class="text-center">Original</th>
                    <th class="text-center">Available</th>
                    <th class="text-end">Batch Value</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                    <tr>
                        <td class="font-monospace small text-pink fw-semibold">{{ $b->batch_no }}</td>
                        <td>{{ $b->purchase_date->format('d M Y') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $b->variant->product->name ?? '—' }}</div>
                            <div class="small text-muted">Size {{ $b->variant->size ?? '' }} / {{ $b->variant->color ?? '' }}</div>
                        </td>
                        <td class="small">
                            @if($b->purchaseItem && $b->purchaseItem->purchase)
                                <a href="{{ route('purchases.show', $b->purchaseItem->purchase) }}" class="text-decoration-none">{{ $b->purchaseItem->purchase->purchase_no }}</a>
                                <div class="text-muted">{{ $b->purchaseItem->purchase->supplier->name ?? '' }}</div>
                            @else
                                <span class="badge bg-light text-dark text-uppercase">{{ $b->source }}</span>
                            @endif
                        </td>
                        <td class="text-end fw-semibold">₹{{ number_format($b->purchase_rate, 2) }}</td>
                        <td class="text-center text-muted">{{ $b->original_qty }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $b->available_qty > 0 ? 'success' : 'secondary' }}">{{ $b->available_qty }}</span>
                        </td>
                        <td class="text-end fw-semibold">₹{{ number_format($b->available_qty * $b->purchase_rate, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No batches found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($batches->hasPages())
        <div class="p-3 border-top">{{ $batches->links() }}</div>
    @endif
</div>
@endsection
