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
        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->string('event')->nullable();
            $table->string('batch_uuid')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('session_id')->nullable();
            $table->string('request_id')->nullable();
            $table->string('route_name')->nullable();
            $table->string('http_method')->nullable();
            $table->string('url')->nullable();
            $table->integer('response_code')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->string('severity')->default('info'); // info, warning, error, critical
            $table->string('category')->nullable(); // authentication, authorization, data_access, admin_action, security_event
            $table->text('additional_context')->nullable();
            $table->timestamps();

            $table->index('log_name');
            $table->index(['subject_type', 'subject_id']);
            $table->index(['causer_type', 'causer_id']);
            $table->index('event');
            $table->index('batch_uuid');
            $table->index('ip_address');
            $table->index('severity');
            $table->index('category');
            $table->index('created_at');
        });

        Schema::create('activity_log_subjects', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('action'); // created, updated, deleted, viewed, exported, etc.
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('change_summary')->nullable();
            $table->unsignedBigInteger('activity_log_id');
            $table->timestamps();

            $table->foreign('activity_log_id')->references('id')->on('activity_log')->onDelete('cascade');
            $table->index(['subject_type', 'subject_id']);
            $table->index('action');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_log_subjects');
        Schema::dropIfExists('activity_log');
    }
};