@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Today's Sales</div>
                <div class="fs-4 fw-bold text-dark mt-1">₹{{ number_format($todaySales, 2) }}</div>
                <div class="small text-muted">{{ $todayInvoices }} invoice(s) today</div>
            </div>
            <div class="ps-stat-icon ps-stat-pink"><i class="bi bi-currency-rupee"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">This Month Sales</div>
                <div class="fs-4 fw-bold text-dark mt-1">₹{{ number_format($monthSales, 2) }}</div>
                @if(auth()->user()->isAdmin() && $monthGrossProfit !== null)
                    <div class="small text-success fw-semibold">FIFO Profit: ₹{{ number_format($monthGrossProfit, 2) }}</div>
                @else
                    <div class="small text-muted">Current month total</div>
                @endif
            </div>
            <div class="ps-stat-icon ps-stat-green"><i class="bi bi-graph-up-arrow"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Stock on Hand</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalStockQty) }} <span class="fs-6 text-muted fw-normal">pcs</span></div>
                @if(auth()->user()->isAdmin() && $stockValuation !== null)
                    <div class="small text-muted">Value: ₹{{ number_format($stockValuation, 0) }}</div>
                @else
                    <div class="small text-muted">{{ $totalProducts }} products · {{ $totalVariants }} variants</div>
                @endif
            </div>
            <div class="ps-stat-icon ps-stat-dark"><i class="bi bi-boxes"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ps-stat-card">
            <div>
                <div class="text-muted small fw-semibold">Stock Alerts</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $lowStockCount }} <span class="fs-6 text-warning fw-semibold">low</span> · {{ $outOfStockCount }} <span class="fs-6 text-danger fw-semibold">out</span></div>
                <div class="small text-muted">{{ $totalCustomers }} registered customers</div>
            </div>
            <div class="ps-stat-icon ps-stat-amber"><i class="bi bi-exclamation-triangle-fill"></i></div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="ps-card h-100">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-bar-chart-fill text-pink me-2"></i>Last 7 Days Sales</h6>
                <a href="{{ route('reports.index', ['type' => 'daily_sales']) }}" class="btn btn-sm btn-outline-pink">View Report</a>
            </div>
            <div class="p-3">
                <canvas id="salesChart" height="115"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ps-card h-100">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-pie-chart-fill text-pink me-2"></i>Category Mix (Month)</h6>
            </div>
            <div class="p-3 d-flex flex-column justify-content-center" style="min-height:240px;">
                @if($categorySales->isEmpty())
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-pie-chart fs-1 d-block mb-2 opacity-25"></i>
                        Complete a sale in POS to see category analytics.
                    </div>
                @else
                    <canvas id="categoryChart" height="200"></canvas>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent Sales -->
    <div class="col-lg-7">
        <div class="ps-card h-100">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-receipt text-pink me-2"></i>Recent Invoices</h6>
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-light">All Sales</a>
            </div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Method</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr>
                                <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-pink text-decoration-none">{{ $sale->invoice_no }}</a></td>
                                <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                                <td><span class="badge bg-light text-dark text-uppercase">{{ $sale->payment_method }}</span></td>
                                <td class="text-end fw-semibold">₹{{ number_format($sale->grand_total, 2) }}</td>
                                <td>
                                    <span class="badge bg-{{ $sale->payment_status === 'paid' ? 'success' : ($sale->payment_status === 'partial' ? 'warning' : 'danger') }}">
                                        {{ ucfirst($sale->payment_status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No sales recorded yet. <a href="{{ route('pos.index') }}" class="text-pink fw-semibold">Start Billing</a></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alerts -->
    <div class="col-lg-5">
        <div class="ps-card h-100">
            <div class="ps-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-bell-fill text-warning me-2"></i>Low Stock Alerts</h6>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('inventory.index', ['filter' => 'low']) }}" class="btn btn-sm btn-light">View All</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead>
                        <tr>
                            <th>Product (Size / Color)</th>
                            <th class="text-center">Stock</th>
                            <th class="text-center">Reorder</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStockVariants as $lv)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $lv->product->name ?? '—' }}</div>
                                    <div class="small text-muted">{{ $lv->size }} / {{ $lv->color }}</div>
                                </td>
                                <td class="text-center"><span class="badge bg-warning text-dark">{{ $lv->available_stock }}</span></td>
                                <td class="text-center text-muted small">{{ $lv->reorder_level }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4"><i class="bi bi-check-circle text-success me-1"></i>All items well stocked!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Sales (₹)',
            data: @json($chartSalesData),
            backgroundColor: 'rgba(236, 72, 153, 0.85)',
            hoverBackgroundColor: '#db2777',
            borderRadius: 8,
            maxBarThickness: 42
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f3edf1' } },
            x: { grid: { display: false } }
        }
    }
});

@if($categorySales->isNotEmpty())
new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: @json($categorySales->pluck('name')),
        datasets: [{
            data: @json($categorySales->pluck('total')),
            backgroundColor: ['#ec4899', '#1f242d', '#f472b6', '#be185d', '#9ca3af', '#fbcfe8'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
@endif
</script>
@endpush
