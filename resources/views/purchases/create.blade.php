@extends('layouts.app')
@section('title', 'New Purchase')
@section('page-title', 'Create Purchase Entry (Multi-Batch FIFO)')

@section('content')
<form action="{{ route('purchases.store') }}" method="POST" id="purchaseForm">
    @csrf
    <div class="ps-card p-4 mb-3">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">Select Supplier</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Purchase Date *</label>
                <input type="date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Supplier Invoice / Ref No</label>
                <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="form-control" placeholder="e.g. INV-2026-101">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Payment Method</label>
                <select name="payment_method" class="form-select">
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="upi">UPI</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                </select>
            </div>
        </div>
    </div>

    <div class="ps-card mb-3">
        <div class="ps-card-header">
            <div>
                <h6 class="mb-0 fw-bold">Purchase Items</h6>
                <div class="small text-muted">Each line item creates its own <strong>separate FIFO inventory batch</strong> — previous purchase rates are never overwritten.</div>
            </div>
            <button type="button" class="btn btn-sm btn-pink" id="addRowBtn"><i class="bi bi-plus-lg me-1"></i>Add Row</button>
        </div>
        <div class="table-responsive">
            <table class="table table-ps mb-0" id="itemsTable">
                <thead>
                    <tr>
                        <th style="min-width:300px;">Product Variant (Size / Color)</th>
                        <th style="width:120px;">Quantity</th>
                        <th style="width:140px;">Buy Rate (₹)</th>
                        <th style="width:110px;">Tax (%)</th>
                        <th class="text-end" style="width:140px;">Line Total</th>
                        <th style="width:55px;"></th>
                    </tr>
                </thead>
                <tbody id="purchaseItemsBody"></tbody>
            </table>
        </div>
    </div>

    <div class="row g-3 justify-content-end">
        <div class="col-lg-6">
            <div class="ps-card p-3 h-100">
                <label class="form-label small fw-semibold">Notes</label>
                <textarea name="notes" class="form-control" rows="4" placeholder="Shipment details, transport, batch notes...">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ps-card p-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal</span>
                    <strong id="lblSubtotal">₹0.00</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tax Total</span>
                    <strong id="lblTax">₹0.00</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Discount (₹)</span>
                    <input type="number" step="0.01" min="0" name="discount_amount" id="discountInput" value="{{ old('discount_amount', 0) }}" class="form-control form-control-sm text-end" style="width:130px;">
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3 fs-5">
                    <span class="fw-bold">Grand Total</span>
                    <span class="fw-bold text-pink" id="lblGrandTotal">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold small">Paid Amount (₹)</span>
                    <input type="number" step="0.01" min="0" name="paid_amount" id="paidInput" value="{{ old('paid_amount', 0) }}" class="form-control text-end" style="width:150px;">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-pink flex-fill py-2"><i class="bi bi-check-circle me-1"></i> Save Purchase &amp; Create Batches</button>
                    <a href="{{ route('purchases.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="variantOptionsTpl">
    <option value="">— Select Variant —</option>
    @foreach($variants as $v)
        <option value="{{ $v->id }}" data-tax="{{ $v->product->tax_rate ?? 0 }}">
            {{ $v->product->name ?? 'Product' }} — Size {{ $v->size }} / {{ $v->color }} ({{ $v->barcode }})
        </option>
    @endforeach
</template>
@endsection

@push('scripts')
<script>
let rowIndex = 0;
function addPurchaseRow() {
    const options = document.getElementById('variantOptionsTpl').innerHTML;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="items[${rowIndex}][product_variant_id]" class="form-select form-select-sm variant-select" required>${options}</select></td>
        <td><input type="number" min="1" name="items[${rowIndex}][quantity]" class="form-control form-control-sm qty-input" value="1" required></td>
        <td><input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_cost]" class="form-control form-control-sm cost-input" value="0" required></td>
        <td><input type="number" step="0.01" min="0" max="100" name="items[${rowIndex}][tax_rate]" class="form-control form-control-sm tax-input" value="0"></td>
        <td class="text-end fw-semibold line-total">₹0.00</td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x"></i></button></td>
    `;
    document.getElementById('purchaseItemsBody').appendChild(tr);
    rowIndex++;
    recalc();
}

function recalc() {
    let sub = 0, tax = 0;
    document.querySelectorAll('#purchaseItemsBody tr').forEach(tr => {
        const q = parseFloat(tr.querySelector('.qty-input').value) || 0;
        const c = parseFloat(tr.querySelector('.cost-input').value) || 0;
        const t = parseFloat(tr.querySelector('.tax-input').value) || 0;
        const ls = q * c;
        const lt = ls * (t / 100);
        sub += ls;
        tax += lt;
        tr.querySelector('.line-total').textContent = '₹' + (ls + lt).toFixed(2);
    });
    const disc = parseFloat(document.getElementById('discountInput').value) || 0;
    const grand = Math.max(0, sub + tax - disc);
    document.getElementById('lblSubtotal').textContent = '₹' + sub.toFixed(2);
    document.getElementById('lblTax').textContent = '₹' + tax.toFixed(2);
    document.getElementById('lblGrandTotal').textContent = '₹' + grand.toFixed(2);
}

document.getElementById('addRowBtn').addEventListener('click', addPurchaseRow);
document.getElementById('purchaseItemsBody').addEventListener('change', function(e) {
    if (e.target.classList.contains('variant-select')) {
        const opt = e.target.selectedOptions[0];
        const tax = opt?.getAttribute('data-tax') || '0';
        e.target.closest('tr').querySelector('.tax-input').value = tax;
    }
    recalc();
});
document.getElementById('purchaseItemsBody').addEventListener('input', recalc);
document.getElementById('discountInput').addEventListener('input', recalc);
document.getElementById('purchaseItemsBody').addEventListener('click', function(e) {
    const btn = e.target.closest('.remove-row');
    if (btn) {
        if (document.querySelectorAll('#purchaseItemsBody tr').length > 1) {
            btn.closest('tr').remove();
            recalc();
        }
    }
});

// Start with one row
addPurchaseRow();
</script>
@endpush
