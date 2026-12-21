@extends('layouts.app')
@section('title', 'Product Variants')
@section('page-title', 'Product Variants (Size & Color)')

@section('content')
<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Barcode, SKU, size, color or product...">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Product</label>
            <select name="product_id" class="form-select">
                <option value="">All Products</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-charcoal flex-fill"><i class="bi bi-filter me-1"></i> Filter</button>
            <a href="{{ route('variants.create') }}" class="btn btn-pink flex-fill"><i class="bi bi-plus-lg me-1"></i> Add Variant</a>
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
                    <th>SKU</th>
                    <th>Barcode</th>
                    <th class="text-end">MRP</th>
                    <th class="text-end">Price</th>
                    <th class="text-center">Stock</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($variants as $v)
                    <tr>
                        <td>
                            <a href="{{ route('products.show', $v->product_id) }}" class="fw-semibold text-dark text-decoration-none">{{ $v->product->name ?? '—' }}</a>
                            <div class="small text-muted">{{ $v->product->category->name ?? '' }}</div>
                        </td>
                        <td><span class="badge bg-dark me-1">{{ $v->size }}</span><span class="badge badge-pink">{{ $v->color }}</span></td>
                        <td class="font-monospace small">{{ $v->sku }}</td>
                        <td class="font-monospace small text-pink fw-semibold">{{ $v->barcode }}</td>
                        <td class="text-end text-muted">₹{{ number_format($v->mrp, 2) }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($v->selling_price, 2) }}</td>
                        <td class="text-center">
                            @if($v->available_stock <= 0)
                                <span class="badge bg-danger">0</span>
                            @elseif($v->available_stock <= $v->reorder_level)
                                <span class="badge bg-warning text-dark">{{ $v->available_stock }}</span>
                            @else
                                <span class="badge bg-success">{{ $v->available_stock }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('barcodes.show', $v) }}" class="btn btn-sm btn-outline-dark" title="Barcode"><i class="bi bi-upc"></i></a>
                            <a href="{{ route('variants.edit', $v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No variants found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($variants->hasPages())
        <div class="p-3 border-top">{{ $variants->links() }}</div>
    @endif
</div>
@endsection
