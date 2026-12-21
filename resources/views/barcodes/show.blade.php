@extends('layouts.app')
@section('title', 'Barcode Preview')
@section('page-title', 'Barcode Label Preview')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="ps-card p-4 text-center">
            <div class="border border-2 border-dark rounded-3 p-3 mx-auto mb-4 bg-white" style="max-width:300px;">
                <div class="fw-extrabold text-uppercase" style="letter-spacing:0.08em;font-size:0.95rem;">{{ $storeName }}</div>
                <div class="fw-semibold small mt-1">{{ $variant->product->name ?? 'Product' }}</div>
                <div class="small text-muted mb-2">Size: <strong>{{ $variant->size }}</strong> · Color: <strong>{{ $variant->color }}</strong></div>
                <div class="d-flex justify-content-center my-2">{!! $svg !!}</div>
                <div class="font-monospace fw-bold small">{{ $variant->barcode }}</div>
                <div class="fw-bold mt-1">MRP: ₹{{ number_format($variant->mrp, 2) }}</div>
            </div>

            <form action="{{ route('barcodes.print') }}" method="GET" target="_blank" class="d-flex justify-content-center align-items-center gap-2 mb-3">
                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                <label class="small fw-semibold">Copies:</label>
                <input type="number" name="qty" min="1" max="200" value="4" class="form-control form-control-sm text-center" style="width:80px;">
                <button type="submit" class="btn btn-pink"><i class="bi bi-printer-fill me-1"></i>Print Labels</button>
            </form>

            <div class="d-flex justify-content-center gap-2">
                <form action="{{ route('barcodes.regenerate', $variant) }}" method="POST" onsubmit="return confirm('Generate a new barcode for this variant? Old printed labels will stop scanning!')">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-repeat me-1"></i>Regenerate Barcode</button>
                </form>
                <a href="{{ route('barcodes.index') }}" class="btn btn-sm btn-light">Back to List</a>
            </div>
        </div>
    </div>
</div>
@endsection
