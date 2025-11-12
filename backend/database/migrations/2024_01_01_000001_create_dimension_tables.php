<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create regions lookup table
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('country_code', 3)->default('PH');
            $table->timestamps();
            
            $table->index('code');
        });

        // Create accounts lookup table
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_number', 20)->unique();
            $table->string('name', 200);
            $table->string('email', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->foreignId('region_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['active', 'suspended', 'terminated'])->default('active');
            $table->timestamps();
            
            $table->index('account_number');
            $table->index(['region_id', 'status']);
        });

        // Create call types lookup table
        Schema::create('call_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('category', 50); // voice, sms, data
            $table->decimal('rate_per_unit', 10, 4)->default(0);
            $table->timestamps();
            
            $table->index('code');
            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_types');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('regions');
    }
};
