<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductVariantController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $productId = $request->input('product_id');

        $variants = ProductVariant::with('product.category')
            ->leftJoin('inventory_batches', 'product_variants.id', '=', 'inventory_batches.product_variant_id')
            ->select(
                'product_variants.*',
                DB::raw('COALESCE(SUM(inventory_batches.available_qty), 0) as available_stock')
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
            ->when($productId, fn ($q) => $q->where('product_variants.product_id', $productId))
            ->groupBy('product_variants.id')
            ->orderByDesc('product_variants.id')
            ->paginate(20)
            ->withQueryString();

        $products = Product::orderBy('name')->get();

        return view('variants.index', compact('variants', 'products', 'search', 'productId'));
    }

    public function create(Request $request)
    {
        $products = Product::active()->orderBy('name')->get();
        $selectedProductId = $request->input('product_id');
        return view('variants.create', compact('products', 'selectedProductId'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:50'],
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('product_variants', 'sku')],
            'barcode' => ['nullable', 'string', 'max:80', Rule::unique('product_variants', 'barcode')],
            'mrp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Prevent duplicate size + color combination per product (including soft-deleted check notice)
        $exists = ProductVariant::withTrashed()
            ->where('product_id', $data['product_id'])
            ->whereRaw('LOWER(size) = ?', [strtolower(trim($data['size']))])
            ->whereRaw('LOWER(color) = ?', [strtolower(trim($data['color']))])
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'size' => 'This Size + Color variant already exists for the selected product.',
            ]);
        }

        $product = Product::findOrFail($data['product_id']);
        $sku = !empty($data['sku']) ? trim($data['sku']) : ProductVariant::generateUniqueSku($product->name, $data['size'], $data['color']);
        $barcode = !empty($data['barcode']) ? trim($data['barcode']) : ProductVariant::generateUniqueBarcode();

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'barcode' => $barcode,
            'size' => trim($data['size']),
            'color' => trim($data['color']),
            'mrp' => $data['mrp'],
            'selling_price' => $data['selling_price'],
            'reorder_level' => $data['reorder_level'] ?? 5,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('products.show', $product)->with('success', "Variant added with barcode {$barcode}.");
    }

    public function bulkStore(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'sizes' => ['required', 'string'], // comma separated e.g. 26,28,30,32
            'colors' => ['required', 'string'], // comma separated e.g. Blue,Black
            'mrp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $sizes = array_values(array_filter(array_map('trim', explode(',', $data['sizes']))));
        $colors = array_values(array_filter(array_map('trim', explode(',', $data['colors']))));

        $created = 0;
        $skipped = 0;

        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $exists = ProductVariant::withTrashed()
                    ->where('product_id', $product->id)
                    ->whereRaw('LOWER(size) = ?', [strtolower($size)])
                    ->whereRaw('LOWER(color) = ?', [strtolower($color)])
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => ProductVariant::generateUniqueSku($product->name, $size, $color),
                    'barcode' => ProductVariant::generateUniqueBarcode(),
                    'size' => $size,
                    'color' => $color,
                    'mrp' => $data['mrp'],
                    'selling_price' => $data['selling_price'],
                    'reorder_level' => $data['reorder_level'] ?? 5,
                    'is_active' => true,
                ]);
                $created++;
            }
        }

        return redirect()->route('products.show', $product)
            ->with('success', "Bulk generator complete: {$created} variants created, {$skipped} duplicates skipped.");
    }

    public function edit(ProductVariant $variant)
    {
        $variant->load('product');
        return view('variants.edit', compact('variant'));
    }

    public function update(Request $request, ProductVariant $variant)
    {
        $data = $request->validate([
            'size' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:50'],
            'sku' => ['required', 'string', 'max:80', Rule::unique('product_variants', 'sku')->ignore($variant->id)],
            'barcode' => ['required', 'string', 'max:80', Rule::unique('product_variants', 'barcode')->ignore($variant->id)],
            'mrp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $exists = ProductVariant::withTrashed()
            ->where('product_id', $variant->product_id)
            ->where('id', '!=', $variant->id)
            ->whereRaw('LOWER(size) = ?', [strtolower(trim($data['size']))])
            ->whereRaw('LOWER(color) = ?', [strtolower(trim($data['color']))])
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'size' => 'Another variant with this Size + Color already exists for this product.',
            ]);
        }

        $variant->update([
            'size' => trim($data['size']),
            'color' => trim($data['color']),
            'sku' => trim($data['sku']),
            'barcode' => trim($data['barcode']),
            'mrp' => $data['mrp'],
            'selling_price' => $data['selling_price'],
            'reorder_level' => $data['reorder_level'] ?? 5,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('products.show', $variant->product_id)->with('success', 'Variant updated successfully.');
    }

    public function destroy(ProductVariant $variant)
    {
        if ($variant->batches()->exists() || $variant->saleItems()->exists()) {
            return back()->with('error', 'Cannot delete variant with stock or sales history. Deactivate it instead.');
        }
        $productId = $variant->product_id;
        $variant->delete();
        return redirect()->route('products.show', $productId)->with('success', 'Variant deleted successfully.');
    }
}
