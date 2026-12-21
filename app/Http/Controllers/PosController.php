<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function __construct(protected SaleService $saleService)
    {
    }

    public function index()
    {
        $categories = Category::active()->orderBy('name')->get();
        $customers = Customer::active()->orderBy('name')->get();
        $defaultTaxRate = (float) Setting::getValue('default_tax_rate', 0);
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $relations = ['product.category'];
        if ($isAdmin) {
            $relations[] = 'availableBatches';
            $relations[] = 'latestBatch';
        }

        $initialVariants = ProductVariant::with($relations)
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock')
            )
            ->where('product_variants.is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->groupBy('product_variants.id')
            ->orderByDesc('available_stock')
            ->limit(40)
            ->get();

        $initialVariantPayloads = $initialVariants
            ->mapWithKeys(fn ($v) => [$v->id => $this->formatVariantForPos($v, $isAdmin)]);

        return view('pos.index', compact('categories', 'customers', 'initialVariants', 'initialVariantPayloads', 'defaultTaxRate', 'isAdmin'));
    }

    /**
     * AJAX: Hardware USB barcode scanner exact lookup.
     */
    public function scanBarcode(Request $request)
    {
        $barcode = trim((string) $request->input('barcode', ''));
        if ($barcode === '') {
            return response()->json(['found' => false, 'message' => 'Please scan or enter a barcode.'], 422);
        }

        $isAdmin = (bool) auth()->user()?->isAdmin();
        $relations = ['product.category'];
        if ($isAdmin) {
            $relations[] = 'availableBatches';
            $relations[] = 'latestBatch';
        }

        $variant = ProductVariant::with($relations)
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock')
            )
            ->where('product_variants.barcode', $barcode)
            ->groupBy('product_variants.id')
            ->first();

        if (!$variant || !$variant->is_active || !$variant->product || !$variant->product->is_active) {
            return response()->json([
                'found' => false,
                'message' => "Barcode '{$barcode}' not found or inactive.",
            ], 404);
        }

        $stock = (int) $variant->available_stock;
        if ($stock <= 0) {
            return response()->json([
                'found' => false,
                'out_of_stock' => true,
                'message' => "{$variant->product->name} ({$variant->size}/{$variant->color}) is OUT OF STOCK.",
            ], 422);
        }

        return response()->json([
            'found' => true,
            'variant' => $this->formatVariantForPos($variant, $isAdmin),
        ]);
    }

    /**
     * AJAX: Manual product search & category filter.
     */
    public function searchProducts(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $categoryId = $request->input('category_id');
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $relations = ['product.category'];
        if ($isAdmin) {
            $relations[] = 'availableBatches';
            $relations[] = 'latestBatch';
        }

        $variants = ProductVariant::with($relations)
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock')
            )
            ->where('product_variants.is_active', true)
            ->whereHas('product', function ($q) use ($categoryId) {
                $q->where('is_active', true);
                if ($categoryId) {
                    $q->where('category_id', $categoryId);
                }
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('product_variants.barcode', 'like', "%{$search}%")
                        ->orWhere('product_variants.sku', 'like', "%{$search}%")
                        ->orWhere('product_variants.size', 'like', "%{$search}%")
                        ->orWhere('product_variants.color', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->groupBy('product_variants.id')
            ->orderByDesc('available_stock')
            ->limit(50)
            ->get()
            ->map(fn ($v) => $this->formatVariantForPos($v, $isAdmin));

        return response()->json(['items' => $variants]);
    }

    /**
     * Complete sale checkout with strict server-side stock & FIFO validation.
     */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'bill_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,upi,card,split,unpaid'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['nullable', 'in:cash,upi,card'],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $sale = $this->saleService->createSale($data);
            return response()->json([
                'success' => true,
                'message' => "Invoice {$sale->invoice_no} generated successfully!",
                'sale' => [
                    'id' => $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'grand_total' => (float) $sale->grand_total,
                    'paid_amount' => (float) $sale->paid_amount,
                    'due_amount' => (float) $sale->due_amount,
                    'change_amount' => (float) $sale->change_amount,
                    'invoice_url' => route('sales.show', $sale),
                    'print_58_url' => route('sales.print', ['sale' => $sale, 'format' => '58mm']),
                    'print_80_url' => route('sales.print', ['sale' => $sale, 'format' => '80mm']),
                    'print_a4_url' => route('sales.print', ['sale' => $sale, 'format' => 'a4']),
                    'pdf_url' => route('sales.pdf', $sale),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    protected function formatVariantForPos(ProductVariant $v, ?bool $includeCosts = null): array
    {
        $includeCosts ??= (bool) auth()->user()?->isAdmin();

        $payload = [
            'id' => $v->id,
            'product_id' => $v->product_id,
            'product_name' => $v->product->name ?? 'Product',
            'category' => $v->product->category->name ?? '',
            'brand' => $v->product->brand ?? '',
            'size' => $v->size,
            'color' => $v->color,
            'sku' => $v->sku,
            'barcode' => $v->barcode,
            'mrp' => (float) $v->mrp,
            'selling_price' => (float) $v->selling_price,
            'tax_rate' => (float) ($v->product->tax_rate ?? 0),
            'stock' => (int) ($v->available_stock ?? 0),
            'reorder_level' => (int) $v->reorder_level,
            'image_url' => $v->product?->image_url,
        ];

        // Never expose purchase cost / FIFO batch rates to non-admin users
        if ($includeCosts) {
            $availableBatches = $v->relationLoaded('availableBatches')
                ? $v->availableBatches
                : $v->availableBatches()->get();

            $fifoBatches = $availableBatches->map(fn ($b) => [
                'batch_no' => $b->batch_no,
                'qty' => (int) $b->available_qty,
                'rate' => round((float) $b->purchase_rate, 2),
            ])->values()->all();

            $buyPrice = !empty($fifoBatches)
                ? $fifoBatches[0]['rate']
                : (($v->relationLoaded('latestBatch') ? $v->latestBatch : $v->latestBatch()->first())?->purchase_rate !== null
                    ? round((float) ($v->relationLoaded('latestBatch') ? $v->latestBatch : $v->latestBatch()->first())->purchase_rate, 2)
                    : null);

            $payload['buy_price'] = $buyPrice;
            $payload['fifo_batches'] = $fifoBatches;
        }

        return $payload;
    }
}
