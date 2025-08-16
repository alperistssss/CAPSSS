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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('sales_representative_id')->nullable();
            
            // Order Details
            $table->enum('type', ['retail', 'wholesale', 'custom', 'recurring'])->default('retail');
            $table->enum('status', ['draft', 'pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'])->default('draft');
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'failed', 'refunded'])->default('pending');
            $table->enum('shipping_status', ['pending', 'processing', 'shipped', 'delivered', 'returned'])->default('pending');
            
            // Customer Information
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone')->nullable();
            $table->text('billing_address');
            $table->text('shipping_address');
            $table->string('billing_city');
            $table->string('billing_state');
            $table->string('billing_postal_code');
            $table->string('billing_country')->default('US');
            $table->string('shipping_city');
            $table->string('shipping_state');
            $table->string('shipping_postal_code');
            $table->string('shipping_country')->default('US');
            
            // Order Information
            $table->text('notes')->nullable();
            $table->text('special_instructions')->nullable();
            $table->date('requested_delivery_date')->nullable();
            $table->date('promised_delivery_date')->nullable();
            $table->date('actual_delivery_date')->nullable();
            
            // Pricing and Costs
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            
            // Payment Information
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('payment_date')->nullable();
            $table->text('payment_notes')->nullable();
            
            // Shipping Information
            $table->string('shipping_method')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('carrier')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->text('shipping_notes')->nullable();
            
            // Production Integration
            $table->unsignedBigInteger('production_order_id')->nullable();
            $table->boolean('requires_production')->default(false);
            $table->date('production_start_date')->nullable();
            $table->date('production_completion_date')->nullable();
            $table->enum('production_status', ['not_started', 'in_progress', 'completed', 'on_hold'])->default('not_started');
            
            // Customer Feedback
            $table->integer('customer_rating')->nullable();
            $table->text('customer_feedback')->nullable();
            $table->timestamp('feedback_date')->nullable();
            $table->boolean('feedback_processed')->default(false);
            
            // Real-time Tracking
            $table->json('tracking_events')->nullable();
            $table->string('current_location')->nullable();
            $table->timestamp('last_tracking_update')->nullable();
            $table->boolean('notifications_enabled')->default(true);
            
            // Audit and Compliance
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('order_history')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Audit Fields
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign Keys
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('sales_representative_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('production_order_id')->references('id')->on('production_orders')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('set null');

            // Indexes for performance
            $table->index(['order_number', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index(['status', 'payment_status']);
            $table->index(['shipping_status', 'status']);
            $table->index(['production_status', 'status']);
            $table->index(['requested_delivery_date', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};