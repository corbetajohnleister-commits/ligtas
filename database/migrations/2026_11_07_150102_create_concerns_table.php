<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concerns', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference')->unique();
            $table->foreignId('resident_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->string('category', 50);
            $table->string('location', 255);
            $table->text('description');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('submitted');
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->index(['barangay_id', 'status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concerns');
    }
};
