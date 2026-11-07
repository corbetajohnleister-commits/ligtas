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
        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('evacuation_center_id')->constrained()->restrictOnDelete();
            $table->foreignId('active_household_id')->nullable()->unique()->constrained('households')->restrictOnDelete();
            $table->timestamp('checked_in_at');
            $table->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('checkout_reason')->nullable();
            $table->string('destination')->nullable();
            $table->string('state', 16)->default('active');
            $table->timestamps();
            $table->index(['evacuation_center_id', 'state']);
            $table->index(['household_id', 'state']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkins');
    }
};
