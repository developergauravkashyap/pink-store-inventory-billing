@extends('layouts.app')
@section('title', 'Add Product')
@section('page-title', 'Add New Product')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="ps-card">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold">Product Details</h6>
                <a href="{{ route('products.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
            <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="p-4">
                @csrf
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Product Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="e.g. Girls Denim Jeans" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Brand</label>
                        <input type="text" name="brand" value="{{ old('brand') }}" class="form-control" placeholder="e.g. Pink Denim">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">GST / Tax Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', 5) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Product Image</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Fabric details, fit, wash care...">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-semibold">Active &amp; visible in POS</label>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-pink px-4"><i class="bi bi-check-lg me-1"></i> Create Product &amp; Add Variants</button>
                    <a href="{{ route('products.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
