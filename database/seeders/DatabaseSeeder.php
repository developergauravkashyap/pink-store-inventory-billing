<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Users
        $admin = User::updateOrCreate(
            ['email' => 'admin@pinkstore.in'],
            [
                'name' => 'Pink Store Admin',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'phone' => '9876543210',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'cashier@pinkstore.in'],
            [
                'name' => 'POS Cashier',
                'password' => Hash::make('cashier123'),
                'role' => 'cashier',
                'phone' => '9876543211',
                'is_active' => true,
            ]
        );

        Auth::login($admin);

        // 2. Store Settings
        $defaultSettings = [
            ['key' => 'store_name', 'value' => 'PINK STORE', 'group' => 'store'],
            ['key' => 'store_tagline', 'value' => "Trendy Girls' Clothing Boutique", 'group' => 'store'],
            ['key' => 'store_address', 'value' => '124 Fashion Street, Main Market, India', 'group' => 'store'],
            ['key' => 'store_phone', 'value' => '+91 98765 43210', 'group' => 'store'],
            ['key' => 'store_email', 'value' => 'billing@pinkstore.in', 'group' => 'store'],
            ['key' => 'store_gst', 'value' => '09ABCDE1234F1Z5', 'group' => 'store'],
            ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'billing'],
            ['key' => 'invoice_prefix', 'value' => 'PS', 'group' => 'billing'],
            ['key' => 'default_tax_rate', 'value' => '5', 'group' => 'billing'],
            ['key' => 'receipt_footer', 'value' => 'Thank you for shopping at PINK STORE! Exchange within 7 days with tag & bill.', 'group' => 'billing'],
            ['key' => 'thermal_width', 'value' => '80mm', 'group' => 'printing'],
            ['key' => 'barcode_label_width', 'value' => '50mm', 'group' => 'printing'],
            ['key' => 'barcode_label_height', 'value' => '30mm', 'group' => 'printing'],
        ];
        foreach ($defaultSettings as $s) {
            Setting::firstOrCreate(['key' => $s['key']], $s);
        }

        // 3. Categories
        $catNames = [
            'Girls Jeans' => 'Denim jeans, jeggings and mom-fit bottoms for girls',
            'Tops' => 'Casual, floral, crop and party tops',
            'Dresses' => 'Frocks, maxi dresses and occasion wear',
            'Kurtis' => 'Cotton, printed and festive Anarkali kurtis',
            'Skirts' => 'Pleated, denim and A-line skirts',
            'Leggings' => 'Comfort stretch daily wear leggings',
            'Co-ord Sets' => 'Matching top and bottom fashion sets',
        ];
        $categories = [];
        foreach ($catNames as $name => $desc) {
            $categories[$name] = Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'is_active' => true]
            );
        }

        // 4. Suppliers
        $supplier1 = Supplier::firstOrCreate(
            ['name' => 'Mumbai Denim Co.'],
            [
                'contact_person' => 'Rajesh Mehta',
                'mobile' => '9820011223',
                'email' => 'orders@mumbaidenim.in',
                'address' => 'Dadar Textile Market, Mumbai',
                'gst_number' => '27AABCM1234F1Z2',
                'opening_balance' => 0,
                'is_active' => true,
            ]
        );
        $supplier2 = Supplier::firstOrCreate(
            ['name' => 'Jaipur Trendz Apparels'],
            [
                'contact_person' => 'Sunita Agarwal',
                'mobile' => '9829033445',
                'email' => 'sales@jaipurtrendz.in',
                'address' => 'Johari Bazaar, Jaipur',
                'gst_number' => '08AAACJ5678G1Z9',
                'opening_balance' => 0,
                'is_active' => true,
            ]
        );

        // 5. Customers
        Customer::firstOrCreate(
            ['mobile' => '9811122233'],
            ['name' => 'Ananya Sharma', 'email' => 'ananya@example.com', 'address' => 'Sector 14, Main Colony']
        );
        Customer::firstOrCreate(
            ['mobile' => '9811144455'],
            ['name' => 'Priya Verma', 'email' => 'priya@example.com', 'address' => 'Model Town, Near Park']
        );
        Customer::firstOrCreate(
            ['mobile' => '9811166677'],
            ['name' => 'Kavya Patel', 'email' => 'kavya@example.com', 'address' => 'Civil Lines, Block B']
        );

        // 6. Sample Products & Variants (only seed stock if no purchases exist yet)
        $catalog = [
            [
                'category' => 'Girls Jeans',
                'name' => 'Girls Denim Jeans',
                'brand' => 'Pink Denim',
                'tax_rate' => 5,
                'description' => 'Soft stretch high-waist denim jeans for girls.',
                'variants' => [
                    ['size' => '26', 'color' => 'Blue', 'mrp' => 699, 'price' => 599, 'reorder' => 5],
                    ['size' => '28', 'color' => 'Blue', 'mrp' => 699, 'price' => 599, 'reorder' => 5],
                    ['size' => '30', 'color' => 'Blue', 'mrp' => 749, 'price' => 649, 'reorder' => 5],
                    ['size' => '32', 'color' => 'Blue', 'mrp' => 749, 'price' => 649, 'reorder' => 5],
                    ['size' => '26', 'color' => 'Black', 'mrp' => 729, 'price' => 629, 'reorder' => 5],
                    ['size' => '28', 'color' => 'Black', 'mrp' => 729, 'price' => 629, 'reorder' => 5],
                ],
            ],
            [
                'category' => 'Tops',
                'name' => 'Floral Puff Sleeve Top',
                'brand' => 'Bloom',
                'tax_rate' => 5,
                'description' => 'Lightweight breathable floral printed summer top.',
                'variants' => [
                    ['size' => 'S', 'color' => 'Pink', 'mrp' => 499, 'price' => 429, 'reorder' => 4],
                    ['size' => 'M', 'color' => 'Pink', 'mrp' => 499, 'price' => 429, 'reorder' => 4],
                    ['size' => 'L', 'color' => 'Pink', 'mrp' => 499, 'price' => 429, 'reorder' => 4],
                    ['size' => 'M', 'color' => 'White', 'mrp' => 499, 'price' => 429, 'reorder' => 4],
                ],
            ],
            [
                'category' => 'Dresses',
                'name' => 'Rose Party Dress',
                'brand' => 'Princess Edit',
                'tax_rate' => 12,
                'description' => 'A-line flared occasion dress with satin belt.',
                'variants' => [
                    ['size' => 'S', 'color' => 'Blush Pink', 'mrp' => 1299, 'price' => 1099, 'reorder' => 3],
                    ['size' => 'M', 'color' => 'Blush Pink', 'mrp' => 1299, 'price' => 1099, 'reorder' => 3],
                    ['size' => 'L', 'color' => 'Wine', 'mrp' => 1399, 'price' => 1199, 'reorder' => 3],
                ],
            ],
            [
                'category' => 'Kurtis',
                'name' => 'Cotton Anarkali Kurti',
                'brand' => 'Jaipur Grace',
                'tax_rate' => 5,
                'description' => 'Hand-block printed pure cotton daily & festive kurti.',
                'variants' => [
                    ['size' => 'S', 'color' => 'Peach', 'mrp' => 899, 'price' => 749, 'reorder' => 4],
                    ['size' => 'M', 'color' => 'Peach', 'mrp' => 899, 'price' => 749, 'reorder' => 4],
                    ['size' => 'L', 'color' => 'Mint', 'mrp' => 899, 'price' => 749, 'reorder' => 4],
                ],
            ],
            [
                'category' => 'Skirts',
                'name' => 'Pleated Mini Skirt',
                'brand' => 'Pink Denim',
                'tax_rate' => 5,
                'description' => 'Trendy pleated skirt with side zip.',
                'variants' => [
                    ['size' => '26', 'color' => 'Black', 'mrp' => 599, 'price' => 499, 'reorder' => 3],
                    ['size' => '28', 'color' => 'Black', 'mrp' => 599, 'price' => 499, 'reorder' => 3],
                    ['size' => '28', 'color' => 'Baby Pink', 'mrp' => 599, 'price' => 499, 'reorder' => 3],
                ],
            ],
            [
                'category' => 'Leggings',
                'name' => 'Ultra Stretch Leggings',
                'brand' => 'ComfortFit',
                'tax_rate' => 5,
                'description' => '4-way stretch ankle length cotton leggings.',
                'variants' => [
                    ['size' => 'Free', 'color' => 'Black', 'mrp' => 299, 'price' => 249, 'reorder' => 8],
                    ['size' => 'Free', 'color' => 'Pink', 'mrp' => 299, 'price' => 249, 'reorder' => 8],
                ],
            ],
            [
                'category' => 'Co-ord Sets',
                'name' => 'Pastel Summer Co-ord Set',
                'brand' => 'Chic Girl',
                'tax_rate' => 12,
                'description' => 'Two-piece relaxed fit crop top and trouser set.',
                'variants' => [
                    ['size' => 'S', 'color' => 'Lavender', 'mrp' => 1499, 'price' => 1249, 'reorder' => 3],
                    ['size' => 'M', 'color' => 'Lavender', 'mrp' => 1499, 'price' => 1249, 'reorder' => 3],
                ],
            ],
        ];

        $createdVariants = [];
        foreach ($catalog as $pData) {
            $product = Product::firstOrCreate(
                ['slug' => Str::slug($pData['name'])],
                [
                    'category_id' => $categories[$pData['category']]->id,
                    'name' => $pData['name'],
                    'brand' => $pData['brand'],
                    'description' => $pData['description'],
                    'tax_rate' => $pData['tax_rate'],
                    'is_active' => true,
                ]
            );

            foreach ($pData['variants'] as $vData) {
                $variant = ProductVariant::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'size' => $vData['size'],
                        'color' => $vData['color'],
                    ],
                    [
                        'sku' => ProductVariant::generateUniqueSku($product->name, $vData['size'], $vData['color']),
                        'barcode' => ProductVariant::generateUniqueBarcode(),
                        'mrp' => $vData['mrp'],
                        'selling_price' => $vData['price'],
                        'reorder_level' => $vData['reorder'],
                        'is_active' => true,
                    ]
                );
                $createdVariants["{$pData['name']}|{$vData['size']}|{$vData['color']}"] = $variant;
            }
        }

        // Seed initial multi-batch purchases only if no purchases exist yet
        if (\App\Models\Purchase::count() === 0) {
            $purchaseService = app(PurchaseService::class);

            // Purchase 1: Older stock including Girls Jeans Size 28 Blue @ ₹250 × 20
            $purchaseService->createPurchase([
                'supplier_id' => $supplier1->id,
                'purchase_date' => now()->subDays(15)->toDateString(),
                'reference_no' => 'MDC-2026-001',
                'discount_amount' => 0,
                'paid_amount' => 15000,
                'payment_method' => 'bank_transfer',
                'notes' => 'Opening denim shipment (Batch 1)',
                'items' => [
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|26|Blue']->id, 'quantity' => 15, 'unit_cost' => 245, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|28|Blue']->id, 'quantity' => 20, 'unit_cost' => 250, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|30|Blue']->id, 'quantity' => 15, 'unit_cost' => 260, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|32|Blue']->id, 'quantity' => 10, 'unit_cost' => 270, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|26|Black']->id, 'quantity' => 10, 'unit_cost' => 255, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|28|Black']->id, 'quantity' => 10, 'unit_cost' => 260, 'tax_rate' => 5],
                ],
            ]);

            // Purchase 2: Newer stock Girls Jeans Size 28 Blue @ ₹280 × 30 (Demonstrates FIFO two-batch costing!)
            $purchaseService->createPurchase([
                'supplier_id' => $supplier1->id,
                'purchase_date' => now()->subDays(5)->toDateString(),
                'reference_no' => 'MDC-2026-014',
                'discount_amount' => 0,
                'paid_amount' => 8820,
                'payment_method' => 'upi',
                'notes' => 'Restock jeans batch 2 at revised rate',
                'items' => [
                    ['product_variant_id' => $createdVariants['Girls Denim Jeans|28|Blue']->id, 'quantity' => 30, 'unit_cost' => 280, 'tax_rate' => 5],
                ],
            ]);

            // Purchase 3: Tops, Dresses, Kurtis, Skirts, Leggings, Co-ords
            $purchaseService->createPurchase([
                'supplier_id' => $supplier2->id,
                'purchase_date' => now()->subDays(3)->toDateString(),
                'reference_no' => 'JTA-2026-089',
                'discount_amount' => 500,
                'paid_amount' => 10000,
                'payment_method' => 'bank_transfer',
                'notes' => 'Seasonal collection',
                'items' => [
                    ['product_variant_id' => $createdVariants['Floral Puff Sleeve Top|S|Pink']->id, 'quantity' => 12, 'unit_cost' => 190, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Floral Puff Sleeve Top|M|Pink']->id, 'quantity' => 15, 'unit_cost' => 190, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Floral Puff Sleeve Top|L|Pink']->id, 'quantity' => 10, 'unit_cost' => 195, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Floral Puff Sleeve Top|M|White']->id, 'quantity' => 3, 'unit_cost' => 190, 'tax_rate' => 5], // low stock!
                    ['product_variant_id' => $createdVariants['Rose Party Dress|S|Blush Pink']->id, 'quantity' => 6, 'unit_cost' => 540, 'tax_rate' => 12],
                    ['product_variant_id' => $createdVariants['Rose Party Dress|M|Blush Pink']->id, 'quantity' => 8, 'unit_cost' => 540, 'tax_rate' => 12],
                    ['product_variant_id' => $createdVariants['Rose Party Dress|L|Wine']->id, 'quantity' => 2, 'unit_cost' => 560, 'tax_rate' => 12], // low stock!
                    ['product_variant_id' => $createdVariants['Cotton Anarkali Kurti|S|Peach']->id, 'quantity' => 10, 'unit_cost' => 340, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Cotton Anarkali Kurti|M|Peach']->id, 'quantity' => 12, 'unit_cost' => 340, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Cotton Anarkali Kurti|L|Mint']->id, 'quantity' => 8, 'unit_cost' => 340, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Pleated Mini Skirt|26|Black']->id, 'quantity' => 8, 'unit_cost' => 220, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Pleated Mini Skirt|28|Black']->id, 'quantity' => 10, 'unit_cost' => 220, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Ultra Stretch Leggings|Free|Black']->id, 'quantity' => 25, 'unit_cost' => 110, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Ultra Stretch Leggings|Free|Pink']->id, 'quantity' => 20, 'unit_cost' => 110, 'tax_rate' => 5],
                    ['product_variant_id' => $createdVariants['Pastel Summer Co-ord Set|S|Lavender']->id, 'quantity' => 5, 'unit_cost' => 580, 'tax_rate' => 12],
                    ['product_variant_id' => $createdVariants['Pastel Summer Co-ord Set|M|Lavender']->id, 'quantity' => 6, 'unit_cost' => 580, 'tax_rate' => 12],
                ],
            ]);
        }

        Auth::logout();
    }
}
