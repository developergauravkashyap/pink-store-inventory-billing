@extends('layouts.app')
@section('title', 'Reports & Analytics')
@section('page-title', 'Reports & Analytics')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $reportTypes = [
        'daily_sales' => 'Daily Sales',
        'monthly_sales' => 'Monthly Sales',
        'product_sales' => 'Product-wise Sales',
        'size_sales' => 'Size-wise Sales',
        'payment_method' => 'Payment Methods',
        'sales_return' => 'Sales Returns',
        'low_stock' => 'Low Stock Alerts',
        'out_of_stock' => 'Out of Stock',
    ];
    if ($isAdmin) {
        $reportTypes = array_merge($reportTypes, [
            'gross_profit' => 'Gross Profit (FIFO)',
            'purchase' => 'Purchase Report',
            'inventory' => 'Inventory Valuation',
            'stock_movement' => 'Stock Movements',
            'supplier_history' => 'Supplier History',
        ]);
    }
@endphp

<div class="ps-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Report Type</label>
            <select name="type" class="form-select">
                @foreach($reportTypes as $key => $label)
                    <option value="{{ $key }}" {{ $reportType === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" name="to" value="{{ $to }}" class="form-control">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-pink flex-fill"><i class="bi bi-bar-chart me-1"></i> Generate</button>
            <a href="{{ route('reports.index', ['type' => $reportType, 'from' => $from, 'to' => $to, 'export' => 'csv']) }}" class="btn btn-outline-dark" title="Export CSV">
                <i class="bi bi-filetype-csv me-1"></i>CSV
            </a>
            <a href="{{ route('reports.index', ['type' => $reportType, 'from' => $from, 'to' => $to, 'export' => 'pdf']) }}" class="btn btn-outline-danger" title="Export PDF">
                <i class="bi bi-file-pdf me-1"></i>PDF
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
@if(!empty($reportData['summary']))
<div class="row g-3 mb-3">
    @foreach($reportData['summary'] as $label => $val)
        <div class="col-6 col-md-3">
            <div class="ps-card p-3">
                <div class="small text-muted fw-semibold">{{ $label }}</div>
                <div class="fs-4 fw-bold text-pink mt-1">{{ $val }}</div>
            </div>
        </div>
    @endforeach
</div>
@endif

<div class="ps-card">
    <div class="ps-card-header">
        <h6 class="mb-0 fw-bold">{{ $reportData['title'] }}</h6>
        <span class="small text-muted">{{ $from }} to {{ $to }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    @foreach($reportData['headers'] as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['rows'] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($reportData['headers']) }}" class="text-center text-muted py-4">No data available for the selected date range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
