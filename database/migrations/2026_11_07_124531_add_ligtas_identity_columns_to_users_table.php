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
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('ulid')->nullable()->unique();
            $table->string('mobile', 24)->nullable();
            $table->string('role', 24)->default('resident');
            $table->string('status', 16)->default('active');
            $table->foreignId('municipality_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('barangay_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('last_login_at')->nullable();
            $table->ipAddress('last_login_ip')->nullable();
            $table->string('terms_version', 32)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->index(['role', 'status']);
            $table->index(['barangay_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['municipality_id']);
            $table->dropForeign(['barangay_id']);
            $table->dropIndex(['role', 'status']);
            $table->dropIndex(['barangay_id', 'role']);
            $table->dropColumn(['ulid', 'mobile', 'role', 'status', 'municipality_id', 'barangay_id', 'last_login_at', 'last_login_ip', 'terms_version', 'consented_at']);
        });
    }
};
