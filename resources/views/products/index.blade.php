@extends('layouts.app')
@section('title', 'Products')
@section('page-title', 'Product Management')

@section('content')
<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Product name or brand...">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="1" {{ $status === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ $status === '0' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-charcoal flex-fill"><i class="bi bi-filter me-1"></i> Filter</button>
            <a href="{{ route('products.create') }}" class="btn btn-pink flex-fill"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
        </div>
    </form>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th class="text-center">Tax %</th>
                    <th class="text-center">Variants</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-2 object-fit-cover" style="width:42px;height:42px;">
                                @else
                                    <div class="rounded-2 bg-pink-soft text-pink d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                        <i class="bi bi-bag-heart"></i>
                                    </div>
                                @endif
                                <div>
                                    <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark text-decoration-none">{{ $product->name }}</a>
                                    <div class="small text-muted text-truncate" style="max-width:240px;">{{ $product->description ?? '—' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-pink">{{ $product->category->name ?? '—' }}</span></td>
                        <td>{{ $product->brand ?? '—' }}</td>
                        <td class="text-center">{{ rtrim(rtrim($product->tax_rate, '0'), '.') ?: '0' }}%</td>
                        <td class="text-center">
                            <a href="{{ route('products.show', $product) }}" class="badge bg-dark text-decoration-none">{{ $product->variants_count }} variants</a>
                        </td>
                        <td><span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-pink" title="Manage Variants"><i class="bi bi-palette"></i></a>
                            <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="p-3 border-top">{{ $products->links() }}</div>
    @endif
</div>
@endsection
