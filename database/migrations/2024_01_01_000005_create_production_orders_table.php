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
        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('sales_order_id')->nullable();
            
            // Production Details
            $table->integer('quantity_ordered');
            $table->integer('quantity_produced')->default(0);
            $table->integer('quantity_defective')->default(0);
            $table->integer('quantity_scrapped')->default(0);
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->enum('status', ['draft', 'planned', 'in_progress', 'on_hold', 'completed', 'cancelled'])->default('draft');
            
            // Scheduling
            $table->date('planned_start_date');
            $table->date('planned_end_date');
            $table->date('actual_start_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->integer('estimated_hours')->default(0);
            $table->integer('actual_hours')->default(0);
            
            // Production Stages
            $table->json('production_stages')->nullable();
            $table->string('current_stage')->nullable();
            $table->integer('stage_progress')->default(0); // Percentage
            
            // Quality Control
            $table->boolean('quality_check_required')->default(true);
            $table->boolean('quality_check_passed')->nullable();
            $table->text('quality_notes')->nullable();
            $table->unsignedBigInteger('quality_inspector_id')->nullable();
            $table->timestamp('quality_check_date')->nullable();
            
            // Materials and Resources
            $table->json('materials_required')->nullable();
            $table->json('materials_consumed')->nullable();
            $table->decimal('material_cost', 10, 2)->default(0);
            $table->decimal('labor_cost', 10, 2)->default(0);
            $table->decimal('overhead_cost', 10, 2)->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            
            // Work Instructions
            $table->text('work_instructions')->nullable();
            $table->json('attachments')->nullable();
            $table->text('special_requirements')->nullable();
            
            // Progress Tracking
            $table->integer('daily_target')->default(0);
            $table->integer('daily_achievement')->default(0);
            $table->decimal('efficiency_rate', 5, 2)->default(0);
            $table->text('delay_reasons')->nullable();
            $table->text('improvement_notes')->nullable();
            
            // Predictive Analytics
            $table->decimal('completion_probability', 5, 2)->default(0);
            $table->integer('estimated_completion_days')->nullable();
            $table->json('risk_factors')->nullable();
            $table->text('mitigation_strategies')->nullable();
            
            // Audit Fields
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('production_manager_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign Keys
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('quality_inspector_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('production_manager_id')->references('id')->on('users')->onDelete('set null');

            // Indexes for performance
            $table->index(['order_number', 'status']);
            $table->index(['product_id', 'status']);
            $table->index(['planned_start_date', 'planned_end_date']);
            $table->index(['status', 'priority']);
            $table->index(['current_stage', 'status']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_orders');
    }
};