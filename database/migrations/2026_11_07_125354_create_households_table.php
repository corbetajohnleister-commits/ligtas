<?php

declare(strict_types=1);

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
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 24)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->text('address');
            $table->string('purok', 191)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relationship', 64)->nullable();
            $table->text('emergency_contact_mobile')->nullable();
            $table->text('emergency_contact_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('households');
    }
};
