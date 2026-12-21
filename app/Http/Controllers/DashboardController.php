<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        $todaySales = (float) Sale::whereDate('sale_date', $today)
            ->where('status', '!=', 'cancelled')
            ->sum('grand_total');
        $todayInvoices = Sale::whereDate('sale_date', $today)
            ->where('status', '!=', 'cancelled')
            ->count();

        $monthSales = (float) Sale::where('sale_date', '>=', $startOfMonth)
            ->where('status', '!=', 'cancelled')
            ->sum('grand_total');

        $totalProducts = Product::count();
        $totalVariants = ProductVariant::count();
        $totalCustomers = Customer::count();
        $totalStockQty = (int) InventoryBatch::sum('available_qty');

        $stockValuation = auth()->user()->isAdmin()
            ? (float) InventoryBatch::where('available_qty', '>', 0)
                ->selectRaw('COALESCE(SUM(available_qty * purchase_rate), 0) as val')
                ->value('val')
            : null;

        // Low stock & Out of stock variants
        $variantStocks = ProductVariant::with('product')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock')
            )
            ->where('product_variants.is_active', true)
            ->groupBy('product_variants.id')
            ->get();

        $lowStockVariants = $variantStocks
            ->filter(fn ($v) => (int) $v->available_stock > 0 && (int) $v->available_stock <= (int) $v->reorder_level)
            ->sortBy('available_stock')
            ->take(8);
        $outOfStockCount = $variantStocks->filter(fn ($v) => (int) $v->available_stock <= 0)->count();
        $lowStockCount = $variantStocks->filter(fn ($v) => (int) $v->available_stock > 0 && (int) $v->available_stock <= (int) $v->reorder_level)->count();

        // Month gross profit (FIFO cost basis) for admin only
        $monthGrossProfit = null;
        if (auth()->user()->isAdmin()) {
            $monthItemStats = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->where('sales.sale_date', '>=', $startOfMonth)
                ->where('sales.status', '!=', 'cancelled')
                ->selectRaw('COALESCE(SUM(sale_items.line_total - sale_items.tax_amount), 0) as net_revenue, COALESCE(SUM(sale_items.total_cost), 0) as fifo_cost')
                ->first();
            $monthBillDisc = (float) Sale::where('sale_date', '>=', $startOfMonth)
                ->where('status', '!=', 'cancelled')
                ->sum('bill_discount_amount');
            $monthGrossProfit = round(((float) $monthItemStats->net_revenue - $monthBillDisc) - (float) $monthItemStats->fifo_cost, 2);
        }

        // Last 7 days sales chart
        $chartLabels = [];
        $chartSalesData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $date->format('d M');
            $chartSalesData[] = round((float) Sale::whereDate('sale_date', $date)
                ->where('status', '!=', 'cancelled')
                ->sum('grand_total'), 2);
        }

        // Category sales breakdown for donut chart
        $categorySales = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('product_variants', 'sale_items.product_variant_id', '=', 'product_variants.id')
            ->join('products', 'product_variants.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales.status', '!=', 'cancelled')
            ->where('sales.sale_date', '>=', $startOfMonth)
            ->select('categories.name', DB::raw('SUM(sale_items.line_total) as total'))
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $recentSales = Sale::with('customer', 'creator')
            ->latest('sale_date')
            ->limit(8)
            ->get();

        $topSelling = SaleItem::select(
                'product_name',
                'size',
                'color',
                DB::raw('SUM(quantity - returned_qty) as sold_qty'),
                DB::raw('SUM(line_total) as revenue')
            )
            ->groupBy('product_name', 'size', 'color')
            ->orderByDesc('sold_qty')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'todaySales',
            'todayInvoices',
            'monthSales',
            'totalProducts',
            'totalVariants',
            'totalCustomers',
            'totalStockQty',
            'stockValuation',
            'lowStockVariants',
            'lowStockCount',
            'outOfStockCount',
            'monthGrossProfit',
            'chartLabels',
            'chartSalesData',
            'categorySales',
            'recentSales',
            'topSelling'
        ));
    }
}
