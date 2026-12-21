<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated routes (Admin + Cashier)
Route::middleware(['auth', 'role:admin,cashier'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'dashboard' : 'pos.index'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // POS Billing & USB Barcode Scanner
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/scan', [PosController::class, 'scanBarcode'])->name('pos.scan');
    Route::get('/pos/search', [PosController::class, 'searchProducts'])->name('pos.search');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    // Sales & Invoices
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
    Route::get('/sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
    Route::post('/sales/{sale}/payment', [SaleController::class, 'addPayment'])->name('sales.payment');

    // Sales Returns & Exchanges
    Route::get('/returns', [SalesReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/create', [SalesReturnController::class, 'create'])->name('returns.create');
    Route::post('/returns/sale/{sale}', [SalesReturnController::class, 'store'])->name('returns.store');
    Route::get('/returns/{salesReturn}', [SalesReturnController::class, 'show'])->name('returns.show');

    // Customers
    Route::resource('customers', CustomerController::class)->except(['create', 'edit']);

    // Reports (Admin-only report types enforced inside ReportController)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Admin-only modules
    Route::middleware('role:admin')->group(function () {
        // Categories
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);

        // Products
        Route::resource('products', ProductController::class);

        // Product Variants
        Route::get('/variants', [ProductVariantController::class, 'index'])->name('variants.index');
        Route::get('/variants/create', [ProductVariantController::class, 'create'])->name('variants.create');
        Route::post('/variants', [ProductVariantController::class, 'store'])->name('variants.store');
        Route::post('/variants/bulk', [ProductVariantController::class, 'bulkStore'])->name('variants.bulk');
        Route::get('/variants/{variant}/edit', [ProductVariantController::class, 'edit'])->name('variants.edit');
        Route::put('/variants/{variant}', [ProductVariantController::class, 'update'])->name('variants.update');
        Route::delete('/variants/{variant}', [ProductVariantController::class, 'destroy'])->name('variants.destroy');

        // Suppliers
        Route::resource('suppliers', SupplierController::class)->except(['create', 'edit']);

        // Purchases & Batches
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::post('/purchases/{purchase}/payment', [PurchaseController::class, 'addPayment'])->name('purchases.payment');

        // Inventory Management
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/batches', [InventoryController::class, 'batches'])->name('inventory.batches');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('/inventory/adjust', [InventoryController::class, 'adjustForm'])->name('inventory.adjust');
        Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust.store');

        // Barcode Management
        Route::get('/barcodes', [BarcodeController::class, 'index'])->name('barcodes.index');
        Route::match(['get', 'post'], '/barcodes/print', [BarcodeController::class, 'print'])->name('barcodes.print');
        Route::get('/barcodes/{variant}', [BarcodeController::class, 'show'])->name('barcodes.show');
        Route::post('/barcodes/{variant}/regenerate', [BarcodeController::class, 'regenerate'])->name('barcodes.regenerate');

        // Settings & Users
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::post('/settings/users/{user}/toggle', [SettingController::class, 'toggleUser'])->name('settings.users.toggle');
    });
});
