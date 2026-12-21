<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\BarcodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarcodeController extends Controller
{
    public function __construct(protected BarcodeService $barcodeService)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $variants = ProductVariant::with('product.category')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select('product_variants.*', DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock'))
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
            ->orderByDesc('product_variants.id')
            ->paginate(25)
            ->withQueryString();

        return view('barcodes.index', compact('variants', 'search'));
    }

    public function show(ProductVariant $variant)
    {
        $variant->load('product');
        $svg = $this->barcodeService->getSvg($variant->barcode, 2, 55);
        $storeName = Setting::getValue('store_name', 'PINK STORE');
        return view('barcodes.show', compact('variant', 'svg', 'storeName'));
    }

    public function print(Request $request)
    {
        $labels = [];
        $storeName = Setting::getValue('store_name', 'PINK STORE');
        $labelWidth = $request->input('width', Setting::getValue('barcode_label_width', '50mm'));
        $labelHeight = $request->input('height', Setting::getValue('barcode_label_height', '30mm'));

        $variantIds = $request->input('variant_ids', []);
        $quantities = $request->input('quantities', []);

        if ($request->filled('variant_id')) {
            $variantIds = [(int) $request->input('variant_id')];
            $quantities = [(int) $request->input('variant_id') => max(1, (int) $request->input('qty', 1))];
        }

        if (empty($variantIds)) {
            return redirect()->route('barcodes.index')->with('error', 'Please select at least one variant to print.');
        }

        $variants = ProductVariant::with('product')->whereIn('id', $variantIds)->get();

        foreach ($variants as $variant) {
            $qty = max(1, min(200, (int) ($quantities[$variant->id] ?? 1)));
            $svg = $this->barcodeService->getSvg($variant->barcode, 2, 42);
            for ($i = 0; $i < $qty; $i++) {
                $labels[] = [
                    'store_name' => $storeName,
                    'product_name' => $variant->product->name ?? 'Product',
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'mrp' => $variant->mrp,
                    'barcode' => $variant->barcode,
                    'svg' => $svg,
                ];
            }
        }

        return view('barcodes.print', compact('labels', 'labelWidth', 'labelHeight'));
    }

    public function regenerate(ProductVariant $variant)
    {
        $variant->barcode = ProductVariant::generateUniqueBarcode();
        $variant->save();
        return back()->with('success', "New unique barcode generated: {$variant->barcode}");
    }
}
