@extends('layouts.app')
@section('title', 'Barcode Management')
@section('page-title', 'Barcode Management (Code 128)')

@section('content')
<div class="ps-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Search Variant</label>
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Barcode, SKU, product name, size or color...">
        </div>
        <div class="col-md-2">
            <button class="btn btn-charcoal w-100"><i class="bi bi-search me-1"></i>Search</button>
        </div>
        <div class="col-md-4 text-md-end">
            <div class="small text-muted">Barcodes store only the unique variant ID (Code 128). Selling price &amp; stock are fetched live from MySQL.</div>
        </div>
    </form>
</div>

<form action="{{ route('barcodes.print') }}" method="POST" target="_blank">
    @csrf
    <div class="ps-card">
        <div class="ps-card-header flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <input type="checkbox" id="selectAll" class="form-check-input mt-0">
                <label for="selectAll" class="small fw-semibold">Select All</label>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select name="width" class="form-select form-select-sm" style="width:110px;">
                    <option value="50mm">50mm wide</option>
                    <option value="38mm">38mm wide</option>
                    <option value="60mm">60mm wide</option>
                </select>
                <select name="height" class="form-select form-select-sm" style="width:110px;">
                    <option value="30mm">30mm tall</option>
                    <option value="25mm">25mm tall</option>
                    <option value="40mm">40mm tall</option>
                </select>
                <button type="submit" class="btn btn-sm btn-pink"><i class="bi bi-printer-fill me-1"></i> Print Selected Labels</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-ps mb-0">
                <thead>
                    <tr>
                        <th style="width:40px;"></th>
                        <th>Product</th>
                        <th>Size / Color</th>
                        <th>Barcode (Code 128)</th>
                        <th class="text-end">MRP</th>
                        <th class="text-center">Stock</th>
                        <th style="width:110px;">Label Qty</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($variants as $v)
                        <tr>
                            <td><input type="checkbox" name="variant_ids[]" value="{{ $v->id }}" class="form-check-input row-check"></td>
                            <td>
                                <div class="fw-semibold">{{ $v->product->name ?? '—' }}</div>
                                <div class="small text-muted font-monospace">{{ $v->sku }}</div>
                            </td>
                            <td><span class="badge bg-dark me-1">{{ $v->size }}</span><span class="badge badge-pink">{{ $v->color }}</span></td>
                            <td class="font-monospace fw-semibold text-pink">{{ $v->barcode }}</td>
                            <td class="text-end">₹{{ number_format($v->mrp, 2) }}</td>
                            <td class="text-center"><span class="badge bg-{{ $v->available_stock > 0 ? 'success' : 'secondary' }}">{{ $v->available_stock }}</span></td>
                            <td><input type="number" min="1" max="200" name="quantities[{{ $v->id }}]" value="{{ max(1, min(50, $v->available_stock ?: 1)) }}" class="form-control form-control-sm text-center"></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('barcodes.show', $v) }}" class="btn btn-sm btn-outline-dark" title="Preview"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('barcodes.print', ['variant_id' => $v->id, 'qty' => max(1, $v->available_stock ?: 1)]) }}" target="_blank" class="btn btn-sm btn-outline-pink" title="Print"><i class="bi bi-printer"></i></a>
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
</form>
@endsection

@push('scripts')
<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});
</script>
@endpush
