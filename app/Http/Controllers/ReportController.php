<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $reportType = $request->input('type', 'daily_sales');
        $from = $request->input('from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('to', Carbon::now()->toDateString());
        $export = $request->input('export'); // csv, pdf

        // Cashier can only access basic sales/payment reports (not purchase/profit!)
        $adminOnlyReports = ['purchase', 'gross_profit', 'supplier_history', 'inventory'];
        if (!auth()->user()->isAdmin() && in_array($reportType, $adminOnlyReports, true)) {
            abort(403, 'Profit, purchase and valuation reports are restricted to Admin.');
        }

        $reportData = $this->buildReportData($reportType, $from, $to);

        if ($export === 'csv') {
            return $this->exportCsv($reportType, $from, $to, $reportData);
        }

        if ($export === 'pdf') {
            $settings = Setting::pluck('value', 'key')->toArray();
            $pdf = Pdf::loadView('reports.pdf', compact('reportType', 'from', 'to', 'reportData', 'settings'))
                ->setPaper('a4', 'landscape');
            return $pdf->download("PinkStore-Report-{$reportType}-{$from}-to-{$to}.pdf");
        }

        return view('reports.index', compact('reportType', 'from', 'to', 'reportData'));
    }

    protected function buildReportData(string $type, string $from, string $to): array
    {
        return match ($type) {
            'daily_sales' => $this->dailySales($from, $to),
            'monthly_sales' => $this->monthlySales($from, $to),
            'purchase' => $this->purchaseReport($from, $to),
            'product_sales' => $this->productWiseSales($from, $to),
            'size_sales' => $this->sizeWiseSales($from, $to),
            'inventory' => $this->inventoryReport('all'),
            'low_stock' => $this->inventoryReport('low'),
            'out_of_stock' => $this->inventoryReport('out'),
            'gross_profit' => $this->grossProfitReport($from, $to),
            'sales_return' => $this->salesReturnReport($from, $to),
            'payment_method' => $this->paymentMethodReport($from, $to),
            'stock_movement' => $this->stockMovementReport($from, $to),
            'supplier_history' => $this->supplierHistoryReport($from, $to),
            default => $this->dailySales($from, $to),
        };
    }

    protected function dailySales(string $from, string $to): array
    {
        $rows = Sale::whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled')
            ->select(
                DB::raw('DATE(sale_date) as sale_day'),
                DB::raw('COUNT(*) as invoices'),
                DB::raw('SUM(subtotal) as subtotal'),
                DB::raw('SUM(item_discount_total + bill_discount_amount) as discount'),
                DB::raw('SUM(tax_amount) as tax'),
                DB::raw('SUM(grand_total) as total'),
                DB::raw('SUM(paid_amount) as paid'),
                DB::raw('SUM(due_amount) as due')
            )
            ->groupBy('sale_day')
            ->orderBy('sale_day', 'desc')
            ->get()
            ->map(fn ($r) => [
                $r->sale_day,
                (int) $r->invoices,
                round((float) $r->subtotal, 2),
                round((float) $r->discount, 2),
                round((float) $r->tax, 2),
                round((float) $r->total, 2),
                round((float) $r->paid, 2),
                round((float) $r->due, 2),
            ])->toArray();

        return [
            'title' => 'Daily Sales Report',
            'headers' => ['Date', 'Invoices', 'Subtotal (₹)', 'Discount (₹)', 'Tax (₹)', 'Grand Total (₹)', 'Paid (₹)', 'Due (₹)'],
            'rows' => $rows,
            'summary' => [
                'Total Invoices' => array_sum(array_column($rows, 1)),
                'Gross Sales' => '₹' . number_format(array_sum(array_column($rows, 5)), 2),
                'Total Collected' => '₹' . number_format(array_sum(array_column($rows, 6)), 2),
                'Total Due' => '₹' . number_format(array_sum(array_column($rows, 7)), 2),
            ],
        ];
    }

    protected function monthlySales(string $from, string $to): array
    {
        $rows = Sale::whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->where('status', '!=', 'cancelled')
            ->select(
                DB::raw("DATE_FORMAT(sale_date, '%Y-%m') as month_key"),
                DB::raw('COUNT(*) as invoices'),
                DB::raw('SUM(item_discount_total + bill_discount_amount) as discount'),
                DB::raw('SUM(tax_amount) as tax'),
                DB::raw('SUM(grand_total) as total')
            )
            ->groupBy('month_key')
            ->orderBy('month_key', 'desc')
            ->get()
            ->map(fn ($r) => [
                $r->month_key,
                (int) $r->invoices,
                round((float) $r->discount, 2),
                round((float) $r->tax, 2),
                round((float) $r->total, 2),
            ])->toArray();

        return [
            'title' => 'Monthly Sales Report',
            'headers' => ['Month', 'Invoices', 'Discounts (₹)', 'Tax (₹)', 'Total Sales (₹)'],
            'rows' => $rows,
            'summary' => [
                'Total Invoices' => array_sum(array_column($rows, 1)),
                'Total Sales' => '₹' . number_format(array_sum(array_column($rows, 4)), 2),
            ],
        ];
    }

    protected function purchaseReport(string $from, string $to): array
    {
        $purchases = Purchase::with('supplier')
            ->whereDate('purchase_date', '>=', $from)
            ->whereDate('purchase_date', '<=', $to)
            ->latest('purchase_date')
            ->get();

        $rows = $purchases->map(fn ($p) => [
            $p->purchase_date->format('Y-m-d'),
            $p->purchase_no,
            $p->supplier->name ?? '—',
            $p->reference_no ?? '—',
            round((float) $p->total_amount, 2),
            round((float) $p->paid_amount, 2),
            round((float) $p->due_amount, 2),
            ucfirst($p->payment_status),
        ])->toArray();

        return [
            'title' => 'Purchase Report',
            'headers' => ['Date', 'Purchase No', 'Supplier', 'Ref No', 'Total (₹)', 'Paid (₹)', 'Due (₹)', 'Status'],
            'rows' => $rows,
            'summary' => [
                'Purchase Orders' => count($rows),
                'Total Purchased' => '₹' . number_format(array_sum(array_column($rows, 4)), 2),
                'Total Paid' => '₹' . number_format(array_sum(array_column($rows, 5)), 2),
                'Total Due' => '₹' . number_format(array_sum(array_column($rows, 6)), 2),
            ],
        ];
    }

    protected function productWiseSales(string $from, string $to): array
    {
        $rows = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereDate('sales.sale_date', '>=', $from)
            ->whereDate('sales.sale_date', '<=', $to)
            ->where('sales.status', '!=', 'cancelled')
            ->select(
                'sale_items.product_name',
                DB::raw('SUM(sale_items.quantity) as sold_qty'),
                DB::raw('SUM(sale_items.returned_qty) as returned_qty'),
                DB::raw('SUM(sale_items.quantity - sale_items.returned_qty) as net_qty'),
                DB::raw('SUM(sale_items.line_total) as revenue')
            )
            ->groupBy('sale_items.product_name')
            ->orderByDesc('net_qty')
            ->get()
            ->map(fn ($r) => [
                $r->product_name,
                (int) $r->sold_qty,
                (int) $r->returned_qty,
                (int) $r->net_qty,
                round((float) $r->revenue, 2),
            ])->toArray();

        return [
            'title' => 'Product-Wise Sales Report',
            'headers' => ['Product', 'Qty Sold', 'Returned', 'Net Qty', 'Revenue (₹)'],
            'rows' => $rows,
            'summary' => [
                'Net Units Sold' => array_sum(array_column($rows, 3)),
                'Total Revenue' => '₹' . number_format(array_sum(array_column($rows, 4)), 2),
            ],
        ];
    }

    protected function sizeWiseSales(string $from, string $to): array
    {
        $rows = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereDate('sales.sale_date', '>=', $from)
            ->whereDate('sales.sale_date', '<=', $to)
            ->where('sales.status', '!=', 'cancelled')
            ->select(
                'sale_items.size',
                'sale_items.color',
                DB::raw('SUM(sale_items.quantity - sale_items.returned_qty) as net_qty'),
                DB::raw('SUM(sale_items.line_total) as revenue')
            )
            ->groupBy('sale_items.size', 'sale_items.color')
            ->orderByDesc('net_qty')
            ->get()
            ->map(fn ($r) => [
                $r->size,
                $r->color,
                (int) $r->net_qty,
                round((float) $r->revenue, 2),
            ])->toArray();

        return [
            'title' => 'Size & Color-Wise Sales Report',
            'headers' => ['Size', 'Color', 'Net Qty Sold', 'Revenue (₹)'],
            'rows' => $rows,
            'summary' => [
                'Total Net Units' => array_sum(array_column($rows, 2)),
                'Total Revenue' => '₹' . number_format(array_sum(array_column($rows, 3)), 2),
            ],
        ];
    }

    protected function inventoryReport(string $mode): array
    {
        $query = ProductVariant::with('product.category')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock'),
                DB::raw('COALESCE(SUM(inventory_batches.available_qty * inventory_batches.purchase_rate), 0) as stock_val')
            )
            ->groupBy('product_variants.id');

        if ($mode === 'low') {
            $query->havingRaw('available_stock > 0 AND available_stock <= product_variants.reorder_level');
            $title = 'Low Stock Alert Report';
        } elseif ($mode === 'out') {
            $query->havingRaw('available_stock <= 0');
            $title = 'Out of Stock Report';
        } else {
            $title = 'Complete Inventory & Valuation Report';
        }

        $variants = $query->orderBy('available_stock')->get();

        $rows = $variants->map(fn ($v) => [
            $v->product->name ?? '—',
            $v->size,
            $v->color,
            $v->sku,
            $v->barcode,
            (int) $v->available_stock,
            (int) $v->reorder_level,
            round((float) $v->selling_price, 2),
            round((float) $v->stock_val, 2),
        ])->toArray();

        return [
            'title' => $title,
            'headers' => ['Product', 'Size', 'Color', 'SKU', 'Barcode', 'Stock', 'Reorder', 'Price (₹)', 'FIFO Value (₹)'],
            'rows' => $rows,
            'summary' => [
                'Variants' => count($rows),
                'Total Units' => array_sum(array_column($rows, 5)),
                'Stock Cost Value' => '₹' . number_format(array_sum(array_column($rows, 8)), 2),
            ],
        ];
    }

    protected function grossProfitReport(string $from, string $to): array
    {
        // Strict FIFO batch-cost profit calculation (sale revenue ex-tax minus actual sale_item_costs, adjusted for returned items!)
        $items = SaleItem::with(['sale', 'costs.batch'])
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereDate('sales.sale_date', '>=', $from)
            ->whereDate('sales.sale_date', '<=', $to)
            ->where('sales.status', '!=', 'cancelled')
            ->select('sale_items.*')
            ->orderByDesc('sales.sale_date')
            ->get();

        $rows = [];
        $totNetRev = 0;
        $totFifoCost = 0;
        $totProfit = 0;

        foreach ($items as $item) {
            $netQty = max(0, (int) $item->quantity - (int) $item->returned_qty);
            $ratio = $item->quantity > 0 ? $netQty / $item->quantity : 0;

            $grossExTax = (float) $item->line_total - (float) $item->tax_amount;
            // Pro-rate bill discount onto item revenue
            $saleBase = max(0, (float) $item->sale->subtotal - (float) $item->sale->item_discount_total);
            if ($saleBase > 0 && (float) $item->sale->bill_discount_amount > 0) {
                $grossExTax -= $grossExTax * ((float) $item->sale->bill_discount_amount / $saleBase);
            }

            $netRev = round($grossExTax * $ratio, 2);

            // Actual FIFO cost minus restored sellable return costs
            $fifoCost = (float) $item->costs->sum(function ($c) {
                $netBatchQty = max(0, (int) $c->quantity - (int) $c->returned_qty);
                return $netBatchQty * (float) $c->unit_cost;
            });
            $fifoCost = round($fifoCost, 2);

            $profit = round($netRev - $fifoCost, 2);
            $margin = $netRev > 0 ? round(($profit / $netRev) * 100, 1) : 0;

            $totNetRev += $netRev;
            $totFifoCost += $fifoCost;
            $totProfit += $profit;

            $rows[] = [
                $item->sale->sale_date->format('Y-m-d'),
                $item->sale->invoice_no,
                "{$item->product_name} ({$item->size}/{$item->color})",
                $netQty,
                $netRev,
                $fifoCost,
                $profit,
                $margin . '%',
            ];
        }

        return [
            'title' => 'Gross Profit Report (Actual FIFO Batch Costing)',
            'headers' => ['Date', 'Invoice', 'Product (Size/Color)', 'Net Qty', 'Net Revenue (₹)', 'FIFO Cost (₹)', 'Gross Profit (₹)', 'Margin'],
            'rows' => $rows,
            'summary' => [
                'Net Revenue (ex-tax)' => '₹' . number_format($totNetRev, 2),
                'Actual FIFO COGS' => '₹' . number_format($totFifoCost, 2),
                'Gross Profit' => '₹' . number_format($totProfit, 2),
                'Avg Margin' => $totNetRev > 0 ? round(($totProfit / $totNetRev) * 100, 1) . '%' : '0%',
            ],
        ];
    }

    protected function salesReturnReport(string $from, string $to): array
    {
        $returns = SalesReturn::with(['sale', 'items.variant.product'])
            ->whereDate('return_date', '>=', $from)
            ->whereDate('return_date', '<=', $to)
            ->latest('return_date')
            ->get();

        $rows = $returns->map(fn ($r) => [
            $r->return_date->format('Y-m-d'),
            $r->return_no,
            $r->sale->invoice_no ?? '—',
            ucfirst($r->return_type),
            strtoupper($r->refund_method),
            (int) $r->items->sum('quantity'),
            round((float) $r->total_refund_amount, 2),
            $r->reason ?? '—',
        ])->toArray();

        return [
            'title' => 'Sales Return Report',
            'headers' => ['Date', 'Return No', 'Invoice No', 'Type', 'Method', 'Qty', 'Refund (₹)', 'Reason'],
            'rows' => $rows,
            'summary' => [
                'Total Returns' => count($rows),
                'Items Returned' => array_sum(array_column($rows, 5)),
                'Total Refunded' => '₹' . number_format(array_sum(array_column($rows, 6)), 2),
            ],
        ];
    }

    protected function paymentMethodReport(string $from, string $to): array
    {
        $rows = Payment::where('payable_type', 'sale')
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->select(
                'payment_method',
                DB::raw('COUNT(*) as tx_count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('payment_method')
            ->orderByDesc('total_amount')
            ->get()
            ->map(fn ($r) => [
                strtoupper($r->payment_method),
                (int) $r->tx_count,
                round((float) $r->total_amount, 2),
            ])->toArray();

        return [
            'title' => 'Payment Method Summary Report',
            'headers' => ['Payment Method', 'Transactions', 'Total Collected (₹)'],
            'rows' => $rows,
            'summary' => [
                'Total Transactions' => array_sum(array_column($rows, 1)),
                'Total Collected' => '₹' . number_format(array_sum(array_column($rows, 2)), 2),
            ],
        ];
    }

    protected function stockMovementReport(string $from, string $to): array
    {
        $movements = InventoryMovement::with(['variant.product', 'batch', 'creator'])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->latest('id')
            ->limit(500)
            ->get();

        $rows = $movements->map(fn ($m) => [
            $m->created_at->format('Y-m-d H:i'),
            $m->variant->display_name ?? '—',
            $m->batch->batch_no ?? '—',
            $m->type_label,
            $m->qty_change,
            $m->qty_before,
            $m->qty_after,
            round((float) $m->unit_cost, 2),
            $m->notes ?? '—',
        ])->toArray();

        return [
            'title' => 'Stock Movement Audit Report',
            'headers' => ['Date/Time', 'Variant', 'Batch', 'Type', 'Change', 'Before', 'After', 'Unit Cost', 'Notes'],
            'rows' => $rows,
            'summary' => [
                'Total Movements' => count($rows),
            ],
        ];
    }

    protected function supplierHistoryReport(string $from, string $to): array
    {
        $suppliers = Supplier::with(['purchases' => function ($q) use ($from, $to) {
            $q->whereDate('purchase_date', '>=', $from)->whereDate('purchase_date', '<=', $to);
        }])->orderBy('name')->get();

        $rows = $suppliers->map(function ($s) {
            $purchased = (float) $s->purchases->sum('total_amount');
            $paid = (float) $s->purchases->sum('paid_amount');
            $due = round($purchased - $paid, 2);
            return [
                $s->name,
                $s->gst_number ?? '—',
                $s->mobile ?? '—',
                $s->purchases->count(),
                round($purchased, 2),
                round($paid, 2),
                $due,
            ];
        })->toArray();

        return [
            'title' => 'Supplier Purchase History Report',
            'headers' => ['Supplier', 'GST No', 'Mobile', 'Orders', 'Purchased (₹)', 'Paid (₹)', 'Period Due (₹)'],
            'rows' => $rows,
            'summary' => [
                'Total Purchased' => '₹' . number_format(array_sum(array_column($rows, 4)), 2),
                'Total Paid' => '₹' . number_format(array_sum(array_column($rows, 5)), 2),
                'Period Due' => '₹' . number_format(array_sum(array_column($rows, 6)), 2),
            ],
        ];
    }

    protected function exportCsv(string $reportType, string $from, string $to, array $reportData)
    {
        $filename = "PinkStore-{$reportType}-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $reportData['headers']);
            foreach ($reportData['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
