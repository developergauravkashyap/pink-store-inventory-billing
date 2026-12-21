@extends('layouts.app')
@section('title', 'Inventory')
@section('page-title', 'Inventory Management')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="ps-stat-card">
            <div><div class="small text-muted fw-semibold">Total Stock</div><div class="fs-4 fw-bold">{{ number_format($totalUnits) }} pcs</div></div>
            <div class="ps-stat-icon ps-stat-pink"><i class="bi bi-boxes"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-stat-card">
            <div><div class="small text-muted fw-semibold">FIFO Cost Valuation</div><div class="fs-4 fw-bold">₹{{ number_format($totalValuation, 2) }}</div></div>
            <div class="ps-stat-icon ps-stat-green"><i class="bi bi-cash-stack"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-stat-card">
            <div><div class="small text-muted fw-semibold">Low Stock Alerts</div><div class="fs-4 fw-bold text-warning">{{ $lowCount }}</div></div>
            <div class="ps-stat-icon ps-stat-amber"><i class="bi bi-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-stat-card">
            <div><div class="small text-muted fw-semibold">Out of Stock</div><div class="fs-4 fw-bold text-danger">{{ $outCount }}</div></div>
            <div class="ps-stat-icon ps-stat-red"><i class="bi bi-x-octagon"></i></div>
        </div>
    </div>
</div>

<!-- Quick Tabs -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-pink"><i class="bi bi-grid me-1"></i>Current Stock</a>
    <a href="{{ route('inventory.batches') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-layers me-1"></i>FIFO Batches</a>
    <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-clock-history me-1"></i>Stock Movements</a>
    <a href="{{ route('inventory.adjust') }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-sliders me-1"></i>Stock Adjustment / Damaged</a>
</div>

<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Product, SKU, barcode, size...">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ $categoryId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Stock Filter</label>
            <select name="filter" class="form-select">
                <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>All Variants</option>
                <option value="in_stock" {{ $filter === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                <option value="low" {{ $filter === 'low' ? 'selected' : '' }}>Low Stock Only</option>
                <option value="out" {{ $filter === 'out' ? 'selected' : '' }}>Out of Stock Only</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-charcoal w-100">Apply</button>
        </div>
    </form>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Size / Color</th>
                    <th>Barcode</th>
                    <th class="text-center">Current Stock</th>
                    <th class="text-center">Reorder</th>
                    <th class="text-end">Selling Price</th>
                    <th class="text-end">FIFO Value</th>
                    <th class="text-end">Batches</th>
                </tr>
            </thead>
            <tbody>
                @forelse($variants as $v)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $v->product->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $v->product->category->name ?? '' }} · {{ $v->sku }}</div>
                        </td>
                        <td><span class="badge bg-dark me-1">{{ $v->size }}</span><span class="badge badge-pink">{{ $v->color }}</span></td>
                        <td class="font-monospace small">{{ $v->barcode }}</td>
                        <td class="text-center">
                            @if($v->available_stock <= 0)
                                <span class="badge bg-danger">OUT (0)</span>
                            @elseif($v->available_stock <= $v->reorder_level)
                                <span class="badge bg-warning text-dark">LOW ({{ $v->available_stock }})</span>
                            @else
                                <span class="badge bg-success">{{ $v->available_stock }}</span>
                            @endif
                        </td>
                        <td class="text-center text-muted small">{{ $v->reorder_level }}</td>
                        <td class="text-end">₹{{ number_format($v->selling_price, 2) }}</td>
                        <td class="text-end fw-semibold">₹{{ number_format($v->stock_value, 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('inventory.batches', ['variant_id' => $v->id, 'show_empty' => 1]) }}" class="btn btn-sm btn-outline-dark">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No inventory records match your filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($variants->hasPages())
        <div class="p-3 border-top">{{ $variants->links() }}</div>
    @endif
</div>
@endsection
