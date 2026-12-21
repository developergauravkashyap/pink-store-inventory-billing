<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BarcodeService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\SalesReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class PinkStoreScenarioTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_10_pink_store_business_scenarios(): void
    {
        $admin = User::where('email', 'admin@pinkstore.in')->first()
            ?? User::create([
                'name' => 'Test Admin',
                'email' => 'testadmin@pinkstore.in',
                'password' => bcrypt('secret123'),
                'role' => 'admin',
                'is_active' => true,
            ]);
        $this->actingAs($admin);

        $category = Category::firstOrCreate(
            ['slug' => 'test-jeans-cat'],
            ['name' => 'Test Jeans Cat', 'is_active' => true]
        );
        $supplier = Supplier::create([
            'name' => 'Test Denim Supplier',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Scenario Girls Jeans',
            'slug' => 'scenario-girls-jeans-' . Str::random(6),
            'brand' => 'Pink Denim',
            'tax_rate' => 5,
            'is_active' => true,
        ]);

        // Scenario 1: Add 100 jeans across different sizes (26, 28, 30, 32)
        $variants = [];
        foreach (['26', '28', '30', '32'] as $size) {
            $variants[$size] = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => ProductVariant::generateUniqueSku($product->name, $size, 'Indigo'),
                'barcode' => ProductVariant::generateUniqueBarcode(),
                'size' => $size,
                'color' => 'Indigo',
                'mrp' => 699,
                'selling_price' => 599,
                'reorder_level' => 5,
                'is_active' => true,
            ]);
        }

        // Verify duplicate size+color prevention at DB level
        $duplicateBlocked = false;
        try {
            ProductVariant::create([
                'product_id' => $product->id,
                'sku' => ProductVariant::generateUniqueSku($product->name, '28', 'Indigo'),
                'barcode' => ProductVariant::generateUniqueBarcode(),
                'size' => '28',
                'color' => 'Indigo',
                'mrp' => 699,
                'selling_price' => 599,
            ]);
        } catch (\Throwable $e) {
            $duplicateBlocked = true;
        }
        $this->assertTrue($duplicateBlocked, 'Duplicate size+color variant must be blocked.');

        $purchaseService = app(PurchaseService::class);
        $saleService = app(SaleService::class);
        $returnService = app(SalesReturnService::class);
        $barcodeService = app(BarcodeService::class);

        // Purchase other sizes (25 + 25 + 50 = 100 jeans total across sizes)
        $purchaseService->createPurchase([
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-01',
            'items' => [
                ['product_variant_id' => $variants['26']->id, 'quantity' => 25, 'unit_cost' => 240, 'tax_rate' => 5],
                ['product_variant_id' => $variants['30']->id, 'quantity' => 25, 'unit_cost' => 260, 'tax_rate' => 5],
                ['product_variant_id' => $variants['32']->id, 'quantity' => 25, 'unit_cost' => 270, 'tax_rate' => 5],
            ],
        ]);

        // Scenario 2: Purchase size 28 at ₹250 for 20 pieces
        $purchaseService->createPurchase([
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-05',
            'items' => [
                ['product_variant_id' => $variants['28']->id, 'quantity' => 20, 'unit_cost' => 250, 'tax_rate' => 5],
            ],
        ]);

        // Scenario 3: Purchase same size 28 at ₹280 for 30 more pieces
        $purchaseService->createPurchase([
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-10',
            'items' => [
                ['product_variant_id' => $variants['28']->id, 'quantity' => 30, 'unit_cost' => 280, 'tax_rate' => 5],
            ],
        ]);

        // Verify both batches preserved separately with different buy rates!
        $batches28 = InventoryBatch::where('product_variant_id', $variants['28']->id)
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        $this->assertCount(2, $batches28);
        $this->assertEquals(250.00, (float) $batches28[0]->purchase_rate);
        $this->assertEquals(20, $batches28[0]->available_qty);
        $this->assertEquals(280.00, (float) $batches28[1]->purchase_rate);
        $this->assertEquals(30, $batches28[1]->available_qty);

        // Scenario 4: Unique Code 128 barcode generated & image renders
        $barcode = $variants['28']->barcode;
        $this->assertNotEmpty($barcode);
        $svg = $barcodeService->getSvg($barcode);
        $this->assertStringContainsString('<svg', $svg);

        // Scenario 5 & 6: Scan barcode via POS endpoint & verify variant lookup
        $scanResp = $this->getJson(route('pos.scan', ['barcode' => $barcode]));
        $scanResp->assertOk()
            ->assertJson(['found' => true])
            ->assertJsonPath('variant.id', $variants['28']->id)
            ->assertJsonPath('variant.stock', 50)
            ->assertJsonPath('variant.selling_price', 599);

        // Unknown barcode returns 404
        $this->getJson(route('pos.scan', ['barcode' => 'INVALID-999999']))
            ->assertStatus(404)
            ->assertJson(['found' => false]);

        // Scenario 7: Sell 3 pieces and verify stock deduction
        $sale = $saleService->createSale([
            'payment_method' => 'cash',
            'paid_amount' => 2000,
            'items' => [
                ['product_variant_id' => $variants['28']->id, 'quantity' => 3, 'discount_amount' => 0],
            ],
        ]);
        $this->assertEquals(47, (int) InventoryBatch::where('product_variant_id', $variants['28']->id)->sum('available_qty'));

        // Scenario 8: Verify FIFO batch costing (must deduct from ₹250 oldest batch first!)
        $saleItem = $sale->items()->first();
        $this->assertEquals(750.00, (float) $saleItem->total_cost); // 3 * 250 = ₹750
        $batches28Fresh = InventoryBatch::where('product_variant_id', $variants['28']->id)->orderBy('purchase_date')->get();
        $this->assertEquals(17, $batches28Fresh[0]->available_qty);
        $this->assertEquals(30, $batches28Fresh[1]->available_qty);

        // Cross-batch FIFO test: Sell 19 more pieces (17 from ₹250 + 2 from ₹280)
        $crossSale = $saleService->createSale([
            'payment_method' => 'upi',
            'items' => [
                ['product_variant_id' => $variants['28']->id, 'quantity' => 19, 'discount_amount' => 0],
            ],
        ]);
        $expectedCrossCost = (17 * 250) + (2 * 280); // 4250 + 560 = 4810
        $this->assertEquals($expectedCrossCost, (float) $crossSale->items()->first()->total_cost);
        $this->assertCount(2, $crossSale->items()->first()->costs);
        $this->assertEquals(28, (int) InventoryBatch::where('product_variant_id', $variants['28']->id)->sum('available_qty'));

        // Scenario 9: Return 1 sellable piece from first sale & verify stock restoration
        $returnService->createReturn($sale, [
            'return_type' => 'refund',
            'refund_method' => 'cash',
            'reason' => 'Size issue',
            'items' => [
                ['sale_item_id' => $saleItem->id, 'quantity' => 1, 'condition' => 'sellable'],
            ],
        ]);
        $this->assertEquals(29, (int) InventoryBatch::where('product_variant_id', $variants['28']->id)->sum('available_qty'));

        // Verify returning MORE than originally sold minus previous returns is blocked
        $overReturnBlocked = false;
        try {
            $returnService->createReturn($sale, [
                'return_type' => 'refund',
                'refund_method' => 'cash',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'quantity' => 3, 'condition' => 'sellable'], // only 2 left returnable!
                ],
            ]);
        } catch (RuntimeException $e) {
            $overReturnBlocked = true;
        }
        $this->assertTrue($overReturnBlocked, 'Over-returning more than sold minus previous returns must be blocked.');

        // Verify damaged return does NOT increase sellable stock
        $returnService->createReturn($sale, [
            'return_type' => 'refund',
            'refund_method' => 'cash',
            'items' => [
                ['sale_item_id' => $saleItem->id, 'quantity' => 1, 'condition' => 'damaged'],
            ],
        ]);
        $this->assertEquals(29, (int) InventoryBatch::where('product_variant_id', $variants['28']->id)->sum('available_qty'));
        $this->assertTrue(
            InventoryMovement::where('product_variant_id', $variants['28']->id)
                ->where('movement_type', 'damaged_return')
                ->exists()
        );

        // Scenario 10: Try selling more than available stock (29) and verify system blocks it
        $oversellBlocked = false;
        try {
            $saleService->createSale([
                'payment_method' => 'cash',
                'items' => [
                    ['product_variant_id' => $variants['28']->id, 'quantity' => 30, 'discount_amount' => 0],
                ],
            ]);
        } catch (RuntimeException $e) {
            $oversellBlocked = true;
        }
        $this->assertTrue($oversellBlocked, 'Overselling beyond available stock must be blocked.');
        $this->assertEquals(29, (int) InventoryBatch::where('product_variant_id', $variants['28']->id)->sum('available_qty'));
    }

    public function test_cashier_cannot_access_admin_modules(): void
    {
        $cashier = User::where('email', 'cashier@pinkstore.in')->first()
            ?? User::create([
                'name' => 'Test Cashier',
                'email' => 'testcashier@pinkstore.in',
                'password' => bcrypt('secret123'),
                'role' => 'cashier',
                'is_active' => true,
            ]);

        $this->actingAs($cashier);
        $this->get(route('pos.index'))->assertOk();
        $this->get(route('sales.index'))->assertOk();
        $this->get(route('customers.index'))->assertOk();
        $this->get(route('purchases.index'))->assertForbidden();
        $this->get(route('settings.index'))->assertForbidden();
        $this->get(route('reports.index', ['type' => 'gross_profit']))->assertForbidden();
    }

    public function test_admin_pages_render_without_errors(): void
    {
        $admin = User::where('email', 'admin@pinkstore.in')->first();
        $this->actingAs($admin);

        foreach ([
            route('dashboard'),
            route('products.index'),
            route('categories.index'),
            route('variants.index'),
            route('purchases.index'),
            route('suppliers.index'),
            route('inventory.index'),
            route('inventory.batches'),
            route('inventory.movements'),
            route('inventory.adjust'),
            route('barcodes.index'),
            route('pos.index'),
            route('sales.index'),
            route('returns.index'),
            route('customers.index'),
            route('reports.index'),
            route('reports.index', ['type' => 'gross_profit']),
            route('settings.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
