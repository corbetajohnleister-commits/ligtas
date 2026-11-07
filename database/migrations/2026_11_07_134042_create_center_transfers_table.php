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
        Schema::create('center_transfers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 32)->unique();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_center_id')->constrained('evacuation_centers')->restrictOnDelete();
            $table->foreignId('to_center_id')->constrained('evacuation_centers')->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 24)->default('draft');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('departure_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('departure_confirmed_at')->nullable();
            $table->foreignId('arrival_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('arrival_confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('center_transfers');
    }
};
