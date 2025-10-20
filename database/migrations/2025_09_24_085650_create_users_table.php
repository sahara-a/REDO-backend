<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id'); // primary key
            $table->string('username', 50)->unique()->index();
            $table->string('email', 150)->unique()->index();
            $table->string('password', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('two_factor_enabled')->default(false);
            
            $table->timestampsTz(); // created_at, updated_at with timezone
            $table->softDeletesTz(); // deleted_at with timezone (audit-friendly)

            // future-proofing
            $table->index(['is_active', 'two_factor_enabled'], 'idx_user_flags');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
