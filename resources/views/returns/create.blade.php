@extends('layouts.app')
@section('title', 'Process Return')
@section('page-title', 'Process Sales Return / Exchange')

@section('content')
<div class="ps-card p-3 mb-3">
    <form method="GET" action="{{ route('returns.create') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search Invoice Number</label>
            <input type="text" name="invoice_no" value="{{ $invoiceNo }}" class="form-control" placeholder="e.g. PS-20261221-0001" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-pink w-100"><i class="bi bi-search me-1"></i>Find Invoice</button>
        </div>
        <div class="col-md-5 text-md-end small text-muted">
            Select an invoice to return sellable or damaged items.
        </div>
    </form>
</div>

@if($notFound)
    <div class="alert alert-warning">Invoice <strong>{{ $invoiceNo }}</strong> was not found.</div>
@endif

@if($sale)
    <form action="{{ route('returns.store', $sale) }}" method="POST">
        @csrf
        <div class="ps-card mb-3">
            <div class="ps-card-header">
                <div>
                    <h6 class="mb-0 fw-bold">Invoice: {{ $sale->invoice_no }}</h6>
                    <div class="small text-muted">{{ $sale->sale_date->format('d M Y H:i') }} · Customer: {{ $sale->customer->name ?? 'Walk-in' }}</div>
                </div>
                <span class="badge bg-dark">Total: ₹{{ number_format($sale->grand_total, 2) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead>
                        <tr>
                            <th>Product (Size / Color)</th>
                            <th class="text-center">Sold</th>
                            <th class="text-center">Prev Returned</th>
                            <th class="text-center">Max Returnable</th>
                            <th class="text-end">Unit Net</th>
                            <th style="width:110px;">Return Qty</th>
                            <th style="width:160px;">Condition</th>
                            <th>Item Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->items as $idx => $item)
                            @php $maxRet = $item->returnable_qty; @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                    <div class="small text-muted">{{ $item->size }} / {{ $item->color }}</div>
                                    <input type="hidden" name="items[{{ $idx }}][sale_item_id]" value="{{ $item->id }}">
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-center text-muted">{{ $item->returned_qty }}</td>
                                <td class="text-center"><span class="badge bg-{{ $maxRet > 0 ? 'success' : 'secondary' }}">{{ $maxRet }}</span></td>
                                <td class="text-end">₹{{ number_format($item->unit_net_price, 2) }}</td>
                                <td>
                                    <input type="number" name="items[{{ $idx }}][quantity]" min="0" max="{{ $maxRet }}" value="0" class="form-control form-control-sm text-center" {{ $maxRet <= 0 ? 'readonly' : '' }}>
                                </td>
                                <td>
                                    <select name="items[{{ $idx }}][condition]" class="form-select form-select-sm" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                        <option value="sellable">Sellable (Restore Stock)</option>
                                        <option value="damaged">Damaged (Separate Log)</option>
                                    </select>
                                    @if($maxRet <= 0)
                                        <input type="hidden" name="items[{{ $idx }}][condition]" value="sellable">
                                    @endif
                                </td>
                                <td><input type="text" name="items[{{ $idx }}][reason]" class="form-control form-control-sm" placeholder="Size issue, defect..."></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ps-card p-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Return Type *</label>
                    <select name="return_type" class="form-select">
                        <option value="refund">Refund</option>
                        <option value="exchange">Exchange</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Refund / Credit Method *</label>
                    <select name="refund_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="exchange_credit">Exchange Credit</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Overall Reason</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g. Customer requested smaller size">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-pink px-4"><i class="bi bi-check2-circle me-1"></i> Process Return &amp; Update Stock</button>
                </div>
            </div>
        </div>
    </form>
@elseif($recentSales->isNotEmpty())
    <div class="ps-card">
        <div class="ps-card-header"><h6 class="mb-0 fw-bold">Recent Invoices (Click to Return)</h6></div>
        <div class="table-responsive">
            <table class="table table-ps mb-0">
                <thead><tr><th>Invoice No</th><th>Date</th><th>Customer</th><th class="text-end">Total</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @foreach($recentSales as $rs)
                        <tr>
                            <td class="fw-semibold">{{ $rs->invoice_no }}</td>
                            <td class="small">{{ $rs->sale_date->format('d M Y H:i') }}</td>
                            <td>{{ $rs->customer->name ?? 'Walk-in' }}</td>
                            <td class="text-end fw-semibold">₹{{ number_format($rs->grand_total, 2) }}</td>
                            <td class="text-end"><a href="{{ route('returns.create', ['invoice_no' => $rs->invoice_no]) }}" class="btn btn-sm btn-outline-pink">Select</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
