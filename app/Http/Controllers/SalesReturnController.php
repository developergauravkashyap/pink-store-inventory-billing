<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesReturn;
use App\Services\SalesReturnService;
use Illuminate\Http\Request;

class SalesReturnController extends Controller
{
    public function __construct(protected SalesReturnService $returnService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $returns = SalesReturn::with(['sale', 'customer', 'creator'])
            ->withCount('items')
            ->when($search, function ($q) use ($search) {
                $q->where('return_no', 'like', "%{$search}%")
                    ->orWhereHas('sale', fn ($s) => $s->where('invoice_no', 'like', "%{$search}%"));
            })
            ->latest('return_date')
            ->paginate(20)
            ->withQueryString();

        return view('returns.index', compact('returns', 'search'));
    }

    public function create(Request $request)
    {
        $invoiceNo = trim((string) $request->input('invoice_no', ''));
        $sale = null;
        $notFound = false;

        if ($invoiceNo !== '') {
            $sale = Sale::with(['customer', 'items', 'returns.items'])
                ->where('invoice_no', $invoiceNo)
                ->first();
            if (!$sale) {
                $notFound = true;
            }
        }

        $recentSales = Sale::with('customer')
            ->where('status', '!=', 'returned')
            ->latest('sale_date')
            ->limit(10)
            ->get();

        return view('returns.create', compact('invoiceNo', 'sale', 'notFound', 'recentSales'));
    }

    public function store(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'return_type' => ['required', 'in:refund,exchange'],
            'refund_method' => ['required', 'in:cash,upi,card,exchange_credit'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
            'items.*.condition' => ['required', 'in:sellable,damaged'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $salesReturn = $this->returnService->createReturn($sale, $data);
            return redirect()->route('returns.show', $salesReturn)
                ->with('success', "Return {$salesReturn->return_no} processed successfully.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(SalesReturn $salesReturn)
    {
        $salesReturn->load(['sale.customer', 'items.saleItem', 'items.variant.product', 'items.restoredBatch', 'creator']);
        return view('returns.show', compact('salesReturn'));
    }
}
