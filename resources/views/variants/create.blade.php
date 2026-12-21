@extends('layouts.app')
@section('title', 'Create Variant')
@section('page-title', 'Add Product Variant')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold">New Size &amp; Color Variant</h6>
                <a href="{{ route('variants.index') }}" class="btn btn-sm btn-light">Back</a>
            </div>
            <form action="{{ route('variants.store') }}" method="POST" class="p-4">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Product *</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" {{ old('product_id', $selectedProductId) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Size *</label>
                        <input type="text" name="size" value="{{ old('size') }}" class="form-control" placeholder="e.g. 26, 28, S, M, L" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Color *</label>
                        <input type="text" name="color" value="{{ old('color') }}" class="form-control" placeholder="e.g. Blue, Black, Pink" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">MRP (₹) *</label>
                        <input type="number" step="0.01" min="0" name="mrp" value="{{ old('mrp') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Selling Price (₹) *</label>
                        <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reorder Level</label>
                        <input type="number" min="0" name="reorder_level" value="{{ old('reorder_level', 5) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SKU (auto if empty)</label>
                        <input type="text" name="sku" value="{{ old('sku') }}" class="form-control" placeholder="Auto-generated">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Barcode (auto if empty)</label>
                        <input type="text" name="barcode" value="{{ old('barcode') }}" class="form-control" placeholder="Auto-generated Code 128">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-pink px-4">Save Variant</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
