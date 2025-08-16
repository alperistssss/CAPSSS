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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->text('description')->nullable();
            $table->text('specifications')->nullable();
            $table->unsignedBigInteger('category_id');
            $table->enum('type', ['raw_material', 'finished_good', 'component', 'service'])->default('finished_good');
            $table->enum('unit', ['piece', 'kg', 'meter', 'liter', 'box', 'set'])->default('piece');
            
            // Pricing
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->decimal('wholesale_price', 10, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->default(0);
            
            // Inventory Management
            $table->integer('current_stock')->default(0);
            $table->integer('minimum_stock')->default(0);
            $table->integer('maximum_stock')->nullable();
            $table->integer('reorder_point')->default(0);
            $table->integer('reorder_quantity')->default(0);
            $table->integer('lead_time_days')->default(0);
            $table->integer('safety_stock')->default(0);
            
            // MRP Fields
            $table->boolean('is_mrp_enabled')->default(false);
            $table->integer('demand_forecast')->default(0);
            $table->decimal('demand_variance', 5, 2)->default(0);
            $table->integer('supplier_lead_time')->default(0);
            $table->decimal('carrying_cost_rate', 5, 2)->default(0);
            $table->decimal('ordering_cost', 10, 2)->default(0);
            
            // Product Attributes
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('dimensions_length', 8, 2)->nullable();
            $table->decimal('dimensions_width', 8, 2)->nullable();
            $table->decimal('dimensions_height', 8, 2)->nullable();
            $table->string('color')->nullable();
            $table->string('material')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            
            // Status and Visibility
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_trackable')->default(true);
            $table->enum('status', ['active', 'inactive', 'discontinued', 'out_of_stock'])->default('active');
            
            // Images and Documents
            $table->json('images')->nullable();
            $table->json('documents')->nullable();
            
            // SEO and Marketing
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('slug')->unique();
            
            // Audit Fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign Keys
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Indexes for performance
            $table->index(['sku', 'status']);
            $table->index(['category_id', 'type', 'status']);
            $table->index(['current_stock', 'reorder_point']);
            $table->index(['is_mrp_enabled', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};