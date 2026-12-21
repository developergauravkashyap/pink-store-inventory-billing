<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(protected SaleService $saleService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $paymentStatus = $request->input('payment_status');
        $paymentMethod = $request->input('payment_method');
        $from = $request->input('from');
        $to = $request->input('to');

        $sales = Sale::with(['customer', 'creator'])
            ->withCount('items')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"));
                });
            })
            ->when($paymentStatus, fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
            ->when($from, fn ($q) => $q->whereDate('sale_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('sale_date', '<=', $to))
            ->latest('sale_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', compact('sales', 'search', 'paymentStatus', 'paymentMethod', 'from', 'to'));
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'items.costs.batch', 'payments', 'returns.items', 'creator']);
        return view('sales.show', compact('sale'));
    }

    public function print(Request $request, Sale $sale)
    {
        $format = in_array($request->input('format', '80mm'), ['58mm', '80mm', 'a4'], true)
            ? $request->input('format', '80mm')
            : '80mm';

        $sale->load(['customer', 'items', 'payments', 'creator']);
        $settings = Setting::pluck('value', 'key')->toArray();

        $view = $format === 'a4' ? 'sales.invoices.a4' : 'sales.invoices.thermal';
        return view($view, compact('sale', 'settings', 'format'));
    }

    public function pdf(Request $request, Sale $sale)
    {
        $sale->load(['customer', 'items', 'payments', 'creator']);
        $settings = Setting::pluck('value', 'key')->toArray();
        $format = 'a4';

        $pdf = Pdf::loadView('sales.invoices.a4-pdf', compact('sale', 'settings', 'format'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$sale->invoice_no}.pdf");
    }

    public function addPayment(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,upi,card'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->saleService->recordPayment($sale, $data);
            return back()->with('success', 'Payment recorded successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
