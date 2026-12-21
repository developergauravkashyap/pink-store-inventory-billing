@extends('layouts.app')
@section('title', $product->name)
@section('page-title', $product->name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="ps-card p-3 d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                @if($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-3 object-fit-cover" style="width:68px;height:68px;">
                @else
                    <div class="rounded-3 bg-pink-soft text-pink d-flex align-items-center justify-content-center fs-2" style="width:68px;height:68px;">
                        <i class="bi bi-bag-heart-fill"></i>
                    </div>
                @endif
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge badge-pink">{{ $product->category->name ?? '—' }}</span>
                        @if($product->brand)<span class="badge bg-light text-dark">{{ $product->brand }}</span>@endif
                        <span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="small text-muted">{{ $product->description ?? 'No description added.' }}</div>
                    <div class="small text-muted mt-1">Tax Rate: <strong>{{ $product->tax_rate }}%</strong></div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit Product</a>
                <a href="{{ route('products.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i></a>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ps-card p-3 h-100 d-flex flex-column justify-content-center">
            <div class="small text-muted fw-semibold">Total Available Stock</div>
            <div class="fs-2 fw-bold text-pink">{{ $product->variants->sum('available_stock') }} <span class="fs-6 text-muted fw-normal">pcs across {{ $product->variants->count() }} variants</span></div>
        </div>
    </div>
</div>

<!-- Variants Table -->
<div class="ps-card mb-3">
    <div class="ps-card-header flex-wrap">
        <h6 class="mb-0 fw-bold"><i class="bi bi-palette-fill text-pink me-2"></i>Size &amp; Color Variants</h6>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-pink" data-bs-toggle="modal" data-bs-target="#bulkVariantModal">
                <i class="bi bi-grid-3x3-gap me-1"></i> Bulk Size×Color Generator
            </button>
            <button class="btn btn-sm btn-pink" data-bs-toggle="modal" data-bs-target="#addVariantModal">
                <i class="bi bi-plus-lg me-1"></i> Add Variant
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Size</th>
                    <th>Color</th>
                    <th>SKU</th>
                    <th>Barcode (Code 128)</th>
                    <th class="text-end">MRP</th>
                    <th class="text-end">Selling Price</th>
                    <th class="text-center">Stock</th>
                    <th class="text-center">Reorder</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($product->variants as $v)
                    <tr>
                        <td><span class="badge bg-dark">{{ $v->size }}</span></td>
                        <td class="fw-semibold">{{ $v->color }}</td>
                        <td class="small text-muted font-monospace">{{ $v->sku }}</td>
                        <td>
                            <a href="{{ route('barcodes.show', $v) }}" class="text-decoration-none font-monospace small fw-semibold text-pink">
                                <i class="bi bi-upc me-1"></i>{{ $v->barcode }}
                            </a>
                        </td>
                        <td class="text-end text-muted">₹{{ number_format($v->mrp, 2) }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($v->selling_price, 2) }}</td>
                        <td class="text-center">
                            @if($v->available_stock <= 0)
                                <span class="badge bg-danger">0 (Out)</span>
                            @elseif($v->available_stock <= $v->reorder_level)
                                <span class="badge bg-warning text-dark">{{ $v->available_stock }} (Low)</span>
                            @else
                                <span class="badge bg-success">{{ $v->available_stock }}</span>
                            @endif
                        </td>
                        <td class="text-center text-muted small">{{ $v->reorder_level }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('barcodes.print', ['variant_id' => $v->id, 'qty' => max(1, $v->available_stock ?: 1)]) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Print Barcodes"><i class="bi bi-printer"></i></a>
                            <a href="{{ route('variants.edit', $v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('variants.destroy', $v) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this variant?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No variants yet. Click <strong>Bulk Size×Color Generator</strong> or <strong>Add Variant</strong>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Add Single Variant Modal -->
<div class="modal fade" id="addVariantModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('variants.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Variant to {{ $product->name }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Size *</label>
                        <input type="text" name="size" class="form-control" placeholder="e.g. 26, 28, S, M, L" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Color *</label>
                        <input type="text" name="color" class="form-control" placeholder="e.g. Blue, Black, Pink" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">MRP (₹) *</label>
                        <input type="number" step="0.01" min="0" name="mrp" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Selling Price (₹) *</label>
                        <input type="number" step="0.01" min="0" name="selling_price" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Reorder Level</label>
                        <input type="number" min="0" name="reorder_level" value="5" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Barcode (auto if empty)</label>
                        <input type="text" name="barcode" class="form-control" placeholder="Auto-generated">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">SKU (auto if empty)</label>
                        <input type="text" name="sku" class="form-control" placeholder="Auto-generated">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-pink">Create Variant</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Variant Generator Modal -->
<div class="modal fade" id="bulkVariantModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('variants.bulk') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Bulk Size × Color Generator</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    Automatically creates unique variants with auto-generated SKUs and Code 128 barcodes. Existing combinations are skipped safely.
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Sizes (comma separated) *</label>
                    <input type="text" name="sizes" class="form-control" placeholder="26, 28, 30, 32" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Colors (comma separated) *</label>
                    <input type="text" name="colors" class="form-control" placeholder="Blue, Black, Pink" required>
                </div>
                <div class="row g-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">MRP (₹) *</label>
                        <input type="number" step="0.01" min="0" name="mrp" class="form-control" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Selling Price *</label>
                        <input type="number" step="0.01" min="0" name="selling_price" class="form-control" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Reorder Lvl</label>
                        <input type="number" min="0" name="reorder_level" value="5" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-pink">Generate Variants</button>
            </div>
        </form>
    </div>
</div>
@endsection
