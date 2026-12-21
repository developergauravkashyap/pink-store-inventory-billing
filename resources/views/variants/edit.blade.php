@extends('layouts.app')
@section('title', 'Edit Variant')
@section('page-title', 'Edit Product Variant')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold">{{ $variant->product->name ?? 'Product' }} — Edit Variant</h6>
                <a href="{{ route('products.show', $variant->product_id) }}" class="btn btn-sm btn-light">Back</a>
            </div>
            <form action="{{ route('variants.update', $variant) }}" method="POST" class="p-4">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Size *</label>
                        <input type="text" name="size" value="{{ old('size', $variant->size) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Color *</label>
                        <input type="text" name="color" value="{{ old('color', $variant->color) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SKU *</label>
                        <input type="text" name="sku" value="{{ old('sku', $variant->sku) }}" class="form-control font-monospace" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Barcode *</label>
                        <input type="text" name="barcode" value="{{ old('barcode', $variant->barcode) }}" class="form-control font-monospace" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">MRP (₹) *</label>
                        <input type="number" step="0.01" min="0" name="mrp" value="{{ old('mrp', $variant->mrp) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Selling Price (₹) *</label>
                        <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', $variant->selling_price) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reorder Level</label>
                        <input type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $variant->reorder_level) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $variant->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Active</label>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-pink px-4">Update Variant</button>
                    <a href="{{ route('products.show', $variant->product_id) }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
