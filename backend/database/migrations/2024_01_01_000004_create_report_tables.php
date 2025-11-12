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
        // Report jobs table for async export tracking
        Schema::create('report_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('report_type', 50); // detail, summary, top-n, per-entity
            $table->string('format', 10); // pdf, xlsx
            $table->json('filters')->nullable();
            $table->enum('status', ['queued', 'running', 'completed', 'failed'])->default('queued');
            $table->integer('total_rows')->nullable();
            $table->integer('processed_rows')->default(0);
            $table->string('current_section', 100)->nullable();
            $table->decimal('percent', 5, 2)->default(0);
            $table->string('file_path')->nullable();
            $table->bigInteger('file_size')->nullable(); // bytes
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('created_at');
            $table->index('uuid');
        });

        // Report presets table for saved filters
        Schema::create('report_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name', 100);
            $table->string('report_type', 50);
            $table->json('filters');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            
            $table->index(['user_id', 'report_type']);
        });

        // Audit log for report generation and downloads
        Schema::create('report_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('report_job_id')->nullable()->constrained()->onDelete('set null');
            $table->string('action', 50); // generate, download, delete
            $table->string('report_type', 50)->nullable();
            $table->json('filters')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at');
            
            $table->index(['user_id', 'created_at']);
            $table->index('report_job_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_audit_logs');
        Schema::dropIfExists('report_presets');
        Schema::dropIfExists('report_jobs');
    }
};
