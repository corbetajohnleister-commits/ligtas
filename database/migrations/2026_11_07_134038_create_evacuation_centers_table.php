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
        Schema::create('evacuation_centers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 32)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('address', 500);
            $table->string('purok', 100)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('capacity');
            $table->string('operating_status', 16)->default('active');
            $table->text('access_note')->nullable();
            $table->string('lead_name')->nullable();
            $table->text('lead_mobile')->nullable();
            $table->foreignId('responsible_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('occupancy_people')->default(0);
            $table->unsignedInteger('occupancy_households')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['barangay_id', 'name']);
            $table->index(['barangay_id', 'operating_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evacuation_centers');
    }
};
