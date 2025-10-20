<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            // canonical string, e.g. "quotations.manage.edit" or "users.view"
            $table->string('name');                 // we’ll unique it with partial index
            // For grouping/UI
            $table->string('module');               // e.g. "quotations", "users"
            $table->string('section')->nullable();  // e.g. "list", "details", "settings"
            $table->string('action');               // e.g. "view", "edit", "delete", "create"
            $table->timestampsTz();
            $table->softDeletesTz();

            // helpful composite index for filtering in UI
            $table->index(['module', 'section', 'action'], 'perm_mod_sec_act_idx');
        });

        // Uniqueness (case-insensitive) for active rows by canonical name
        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS permissions_name_unique_active
            ON permissions (LOWER(name))
            WHERE deleted_at IS NULL;
        ");

        // Also ensure (module, section, action) is unique when active
        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS permissions_triplet_unique_active
            ON permissions (LOWER(module), COALESCE(LOWER(section), ''), LOWER(action))
            WHERE deleted_at IS NULL;
        ");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS permissions_name_unique_active;');
        DB::statement('DROP INDEX IF EXISTS permissions_triplet_unique_active;');
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex('perm_mod_sec_act_idx');
        });
        Schema::dropIfExists('permissions');
    }
};
