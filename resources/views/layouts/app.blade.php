<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $storeSettings['store_name'] ?? 'PINK STORE' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pink-store.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="ps-sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar -->
    <aside class="ps-sidebar" id="psSidebar">
        <a href="{{ route(auth()->user()->isAdmin() ? 'dashboard' : 'pos.index') }}" class="ps-brand">
            <div class="ps-brand-icon"><i class="bi bi-bag-heart-fill"></i></div>
            <div>
                <div class="ps-brand-text">{{ $storeSettings['store_name'] ?? 'PINK STORE' }}</div>
                <div class="ps-brand-sub">Retail & POS Suite</div>
            </div>
        </a>

        <nav class="ps-nav">
            <div class="ps-nav-section">Main</div>
            <a href="{{ route('dashboard') }}" class="ps-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
            </a>
            <a href="{{ route('pos.index') }}" class="ps-nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                <i class="bi bi-upc-scan"></i> <span>POS Billing</span>
            </a>

            @if(auth()->user()->isAdmin())
            <div class="ps-nav-section">Catalog</div>
            <a href="{{ route('products.index') }}" class="ps-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-stars"></i> <span>Products</span>
            </a>
            <a href="{{ route('categories.index') }}" class="ps-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags-fill"></i> <span>Categories</span>
            </a>
            <a href="{{ route('variants.index') }}" class="ps-nav-link {{ request()->routeIs('variants.*') ? 'active' : '' }}">
                <i class="bi bi-palette-fill"></i> <span>Product Variants</span>
            </a>

            <div class="ps-nav-section">Stock & Procurement</div>
            <a href="{{ route('purchases.index') }}" class="ps-nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                <i class="bi bi-cart-plus-fill"></i> <span>Purchases</span>
            </a>
            <a href="{{ route('suppliers.index') }}" class="ps-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> <span>Suppliers</span>
            </a>
            <a href="{{ route('inventory.index') }}" class="ps-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                <i class="bi bi-boxes"></i> <span>Inventory</span>
            </a>
            <a href="{{ route('barcodes.index') }}" class="ps-nav-link {{ request()->routeIs('barcodes.*') ? 'active' : '' }}">
                <i class="bi bi-upc"></i> <span>Barcode Management</span>
            </a>
            @endif

            <div class="ps-nav-section">Transactions</div>
            <a href="{{ route('sales.index') }}" class="ps-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i> <span>Sales</span>
            </a>
            <a href="{{ route('returns.index') }}" class="ps-nav-link {{ request()->routeIs('returns.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-return-left"></i> <span>Sales Returns</span>
            </a>
            <a href="{{ route('customers.index') }}" class="ps-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> <span>Customers</span>
            </a>

            <div class="ps-nav-section">Insights & System</div>
            <a href="{{ route('reports.index') }}" class="ps-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line-fill"></i> <span>Reports</span>
            </a>
            @if(auth()->user()->isAdmin())
            <a href="{{ route('settings.index') }}" class="ps-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear-fill"></i> <span>Settings</span>
            </a>
            @endif
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-truncate me-2">
                    <div class="fw-semibold small text-white text-truncate">{{ auth()->user()->name }}</div>
                    <div class="small" style="color:#f9a8d4;font-size:0.7rem;">{{ strtoupper(auth()->user()->role) }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light border-opacity-25" title="Sign Out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="ps-main">
        <header class="ps-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'Dashboard')</h5>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill bg-pink-soft text-pink border border-danger-subtle d-none d-md-inline-flex align-items-center gap-1 px-3 py-2">
                    <i class="bi bi-calendar3"></i> {{ now()->format('d M Y') }}
                </span>
                @if(!request()->routeIs('pos.index'))
                <a href="{{ route('pos.index') }}" class="btn btn-sm btn-pink rounded-pill px-3">
                    <i class="bi bi-upc-scan me-1"></i> New Bill (POS)
                </a>
                @endif
            </div>
        </header>

        <main class="ps-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Please fix the following errors:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('psSidebar').classList.toggle('show');
            document.getElementById('sidebarBackdrop').classList.toggle('show');
        });
        document.getElementById('sidebarBackdrop')?.addEventListener('click', function() {
            document.getElementById('psSidebar').classList.remove('show');
            document.getElementById('sidebarBackdrop').classList.remove('show');
        });
    </script>
    @stack('scripts')
</body>
</html>
