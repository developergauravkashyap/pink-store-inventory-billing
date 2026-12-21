<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(protected PurchaseService $purchaseService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $supplierId = $request->input('supplier_id');
        $status = $request->input('payment_status');

        $purchases = Purchase::with(['supplier', 'creator'])
            ->withCount('items')
            ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('purchase_no', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            }))
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.index', compact('purchases', 'suppliers', 'search', 'supplierId', 'status'));
    }

    public function create()
    {
        $suppliers = Supplier::active()->orderBy('name')->get();
        $variants = ProductVariant::with('product')
            ->where('is_active', true)
            ->get()
            ->sortBy(fn ($v) => ($v->product->name ?? '') . ' ' . $v->color . ' ' . $v->size)
            ->values();

        return view('purchases.create', compact('suppliers', 'variants'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:cash,upi,card,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $purchase = $this->purchaseService->createPurchase($data);
            return redirect()->route('purchases.show', $purchase)
                ->with('success', "Purchase {$purchase->purchase_no} saved & separate FIFO inventory batches created.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.variant.product', 'items.batch', 'payments', 'creator']);
        return view('purchases.show', compact('purchase'));
    }

    public function addPayment(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,upi,card,bank_transfer'],
            'payment_date' => ['nullable', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->purchaseService->recordPayment($purchase, $data);
            return back()->with('success', 'Supplier payment recorded successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
