<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('invoice_no', 50)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->dateTime('sale_date');
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('item_discount_total', 12, 2)->default(0.00);
            $table->decimal('bill_discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('due_amount', 12, 2)->default(0.00);
            $table->decimal('change_amount', 12, 2)->default(0.00);
            $table->string('payment_method', 20)->default('cash'); // cash, upi, card, split
            $table->string('payment_status', 20)->default('paid'); // paid, partial, unpaid
            $table->string('status', 20)->default('completed'); // completed, partial_return, returned, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sale_date', 'payment_status']);
            $table->index('customer_id');
            $table->index('payment_method');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('product_name', 180);
            $table->string('size', 50);
            $table->string('color', 50);
            $table->string('sku', 80);
            $table->string('barcode', 80);
            $table->integer('quantity');
            $table->integer('returned_qty')->default(0);
            $table->decimal('mrp', 12, 2)->default(0.00);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->decimal('total_cost', 12, 2)->default(0.00);
            $table->timestamps();

            $table->index(['sale_id', 'product_variant_id']);
        });

        Schema::create('sale_item_costs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
            $table->foreignId('inventory_batch_id')->constrained('inventory_batches')->restrictOnDelete();
            $table->integer('quantity');
            $table->integer('returned_qty')->default(0);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 12, 2);
            $table->timestamps();

            $table->index(['sale_item_id', 'inventory_batch_id']);
        });

        Schema::create('sales_returns', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('return_no', 50)->unique();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->dateTime('return_date');
            $table->string('return_type', 20)->default('refund'); // refund, exchange
            $table->decimal('total_refund_amount', 12, 2)->default(0.00);
            $table->string('refund_method', 20)->default('cash'); // cash, upi, card, exchange_credit
            $table->string('reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sale_id', 'return_date']);
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
            $table->foreignId('sale_item_id')->constrained('sale_items')->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->integer('quantity');
            $table->string('condition', 20)->default('sellable'); // sellable, damaged
            $table->decimal('unit_refund_price', 12, 2);
            $table->decimal('line_refund_amount', 12, 2);
            $table->decimal('restored_cost', 12, 2)->default(0.00);
            $table->foreignId('restored_batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('payable_type', 30); // sale, purchase
            $table->unsignedBigInteger('payable_id');
            $table->dateTime('payment_date');
            $table->string('payment_method', 20); // cash, upi, card, bank_transfer
            $table->decimal('amount', 12, 2);
            $table->string('reference_no', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payable_type', 'payable_id']);
            $table->index(['payment_date', 'payment_method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('sale_item_costs');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
