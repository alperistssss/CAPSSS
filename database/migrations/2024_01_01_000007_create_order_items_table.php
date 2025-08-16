<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('production_order_id')->nullable();
            
            // Item Details
            $table->string('product_name');
            $table->string('product_sku');
            $table->text('product_description')->nullable();
            $table->json('product_specifications')->nullable();
            $table->json('product_images')->nullable();
            
            // Quantity and Pricing
            $table->integer('quantity');
            $table->integer('quantity_shipped')->default(0);
            $table->integer('quantity_backordered')->default(0);
            $table->integer('quantity_cancelled')->default(0);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total', 12, 2);
            
            // Customization Options
            $table->json('custom_options')->nullable();
            $table->text('custom_instructions')->nullable();
            $table->decimal('customization_cost', 10, 2)->default(0);
            
            // Production Requirements
            $table->boolean('requires_production')->default(false);
            $table->boolean('is_custom_product')->default(false);
            $table->text('production_notes')->nullable();
            $table->date('production_deadline')->nullable();
            $table->enum('production_priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            
            // Inventory and Fulfillment
            $table->boolean('in_stock')->default(true);
            $table->integer('available_stock')->default(0);
            $table->date('expected_restock_date')->nullable();
            $table->enum('fulfillment_status', ['pending', 'partial', 'fulfilled', 'backordered', 'cancelled'])->default('pending');
            
            // Shipping and Delivery
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('dimensions_length', 8, 2)->nullable();
            $table->decimal('dimensions_width', 8, 2)->nullable();
            $table->decimal('dimensions_height', 8, 2)->nullable();
            $table->string('shipping_class')->nullable();
            $table->decimal('shipping_cost', 10, 2)->default(0);
            
            // Quality and Returns
            $table->boolean('quality_check_passed')->nullable();
            $table->text('quality_notes')->nullable();
            $table->boolean('returnable')->default(true);
            $table->integer('return_window_days')->default(30);
            $table->text('return_notes')->nullable();
            
            // Status Tracking
            $table->enum('status', ['active', 'cancelled', 'refunded', 'returned'])->default('active');
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            
            // Audit Fields
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign Keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('production_order_id')->references('id')->on('production_orders')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Indexes for performance
            $table->index(['order_id', 'status']);
            $table->index(['product_id', 'fulfillment_status']);
            $table->index(['production_order_id', 'status']);
            $table->index(['fulfillment_status', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};