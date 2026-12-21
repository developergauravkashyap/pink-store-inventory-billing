@extends('layouts.app')
@section('title', 'Stock Adjustment')
@section('page-title', 'Stock Adjustment / Damaged Stock')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold">Manual Stock Transaction</h6>
                <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-light">Back to Inventory</a>
            </div>
            <form action="{{ route('inventory.adjust.store') }}" method="POST" class="p-4">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Product Variant *</label>
                        <select name="product_variant_id" class="form-select" required>
                            <option value="">Select Variant</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}">
                                    {{ $v->product->name ?? '' }} — {{ $v->size }} / {{ $v->color }} (Current: {{ $v->available_stock }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Transaction Type *</label>
                        <select name="action" id="actionType" class="form-select" required>
                            <option value="adjustment_in">Stock Adjustment (+ Add)</option>
                            <option value="opening_in">Opening Stock (+ Add)</option>
                            <option value="adjustment_out">Stock Adjustment (- Remove FIFO)</option>
                            <option value="damage_out">Damaged Stock Write-Off (- FIFO)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Quantity *</label>
                        <input type="number" min="1" name="quantity" class="form-control" required>
                    </div>
                    <div class="col-md-3" id="costGroup">
                        <label class="form-label small fw-semibold">Unit Cost (₹)</label>
                        <input type="number" step="0.01" min="0" name="unit_cost" value="0" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Reason / Notes *</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Stock audit correction / torn fabric damage" required>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-pink px-4"><i class="bi bi-check-lg me-1"></i> Record Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('actionType').addEventListener('change', function() {
    const isAdd = ['opening_in', 'adjustment_in'].includes(this.value);
    document.getElementById('costGroup').style.opacity = isAdd ? '1' : '0.45';
});
</script>
@endpush
