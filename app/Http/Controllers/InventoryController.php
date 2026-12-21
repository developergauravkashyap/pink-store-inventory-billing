<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $filter = $request->input('filter', 'all'); // all, low, out, in_stock
        $categoryId = $request->input('category_id');

        $query = ProductVariant::with('product.category')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock'),
                DB::raw('COALESCE(SUM(inventory_batches.available_qty * inventory_batches.purchase_rate), 0) as stock_value')
            )
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('product_variants.sku', 'like', "%{$search}%")
                        ->orWhere('product_variants.barcode', 'like', "%{$search}%")
                        ->orWhere('product_variants.size', 'like', "%{$search}%")
                        ->orWhere('product_variants.color', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($categoryId, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $categoryId)))
            ->groupBy('product_variants.id');

        if ($filter === 'out') {
            $query->havingRaw('available_stock <= 0');
        } elseif ($filter === 'low') {
            $query->havingRaw('available_stock > 0 AND available_stock <= product_variants.reorder_level');
        } elseif ($filter === 'in_stock') {
            $query->havingRaw('available_stock > 0');
        }

        $variants = $query->orderBy('product_variants.product_id')->orderBy('product_variants.color')->paginate(25)->withQueryString();

        $totalUnits = (int) InventoryBatch::sum('available_qty');
        $totalValuation = (float) InventoryBatch::where('available_qty', '>', 0)
            ->selectRaw('COALESCE(SUM(available_qty * purchase_rate), 0) as v')
            ->value('v');
        $allVariantCounts = ProductVariant::leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select('product_variants.id', 'product_variants.reorder_level', DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as stock'))
            ->groupBy('product_variants.id', 'product_variants.reorder_level')
            ->get();
        $lowCount = $allVariantCounts->filter(fn ($r) => (int) $r->stock > 0 && (int) $r->stock <= (int) $r->reorder_level)->count();
        $outCount = $allVariantCounts->filter(fn ($r) => (int) $r->stock <= 0)->count();

        $categories = Category::orderBy('name')->get();

        return view('inventory.index', compact(
            'variants',
            'categories',
            'search',
            'filter',
            'categoryId',
            'totalUnits',
            'totalValuation',
            'lowCount',
            'outCount'
        ));
    }

    public function batches(Request $request)
    {
        $variantId = $request->input('variant_id');
        $showEmpty = $request->boolean('show_empty', false);

        $batches = InventoryBatch::with(['variant.product', 'purchaseItem.purchase.supplier'])
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
            ->when(!$showEmpty, fn ($q) => $q->where('available_qty', '>', 0))
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(25)
            ->withQueryString();

        $variants = ProductVariant::with('product')->get()->sortBy(fn ($v) => ($v->product->name ?? '') . ' ' . $v->size);

        return view('inventory.batches', compact('batches', 'variants', 'variantId', 'showEmpty'));
    }

    public function movements(Request $request)
    {
        $variantId = $request->input('variant_id');
        $type = $request->input('movement_type');
        $from = $request->input('from');
        $to = $request->input('to');

        $movements = InventoryMovement::with(['variant.product', 'batch', 'creator'])
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
            ->when($type, fn ($q) => $q->where('movement_type', $type))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $variants = ProductVariant::with('product')->get()->sortBy(fn ($v) => ($v->product->name ?? '') . ' ' . $v->size);

        return view('inventory.movements', compact('movements', 'variants', 'variantId', 'type', 'from', 'to'));
    }

    public function adjustForm()
    {
        $variants = ProductVariant::with('product')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select('product_variants.*', DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock'))
            ->groupBy('product_variants.id')
            ->get()
            ->sortBy(fn ($v) => ($v->product->name ?? '') . ' ' . $v->color . ' ' . $v->size);

        return view('inventory.adjust', compact('variants'));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'exists:product_variants,id'],
            'action' => ['required', 'in:opening_in,adjustment_in,adjustment_out,damage_out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'max:255'],
        ]);

        try {
            if (in_array($data['action'], ['opening_in', 'adjustment_in'], true)) {
                $cost = (float) ($data['unit_cost'] ?? 0);
                $this->inventoryService->addBatch(
                    variantId: (int) $data['product_variant_id'],
                    quantity: (int) $data['quantity'],
                    purchaseRate: $cost,
                    purchaseDate: now()->toDateString(),
                    source: $data['action'] === 'opening_in' ? 'opening' : 'adjustment',
                    movementType: $data['action'],
                    notes: $data['notes']
                );
            } else {
                $this->inventoryService->deductFIFO(
                    variantId: (int) $data['product_variant_id'],
                    quantity: (int) $data['quantity'],
                    movementType: $data['action'],
                    referenceType: 'manual_adjustment',
                    referenceId: null,
                    notes: $data['notes']
                );
            }

            return redirect()->route('inventory.movements')->with('success', 'Inventory adjusted and movement recorded.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
