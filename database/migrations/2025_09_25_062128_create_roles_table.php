<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            // citext + soft delete aware unique
            $table->string('name');            // we'll enforce uniqueness with a partial index
            $table->string('description')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        // Unique name (case-insensitive) only for not-deleted rows
        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS roles_name_unique_active
            ON roles (LOWER(name))
            WHERE deleted_at IS NULL;
        ");
        // Fast lookup by name
        DB::statement("CREATE INDEX IF NOT EXISTS roles_name_idx ON roles (LOWER(name));");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS roles_name_unique_active;');
        DB::statement('DROP INDEX IF EXISTS roles_name_idx;');
        Schema::dropIfExists('roles');
    }
};
