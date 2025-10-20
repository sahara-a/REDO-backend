<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('progress_scopes', function (Blueprint $table) {
            // meta
            $table->date('start_date')->nullable()->after('scope_description');
            $table->date('end_date')->nullable()->after('start_date');

            // either enum or string; string is simpler/portable
            $table->string('priority', 10)->default('medium')->after('end_date');

            // owner (FK optional)
            $table->unsignedBigInteger('owner_id')->nullable()->after('priority');
            // If you have users table and want FK, uncomment:
            // $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();

            // nice to have
            $table->index('id_client_quotation');
        });
    }

    public function down(): void
    {
        Schema::table('progress_scopes', function (Blueprint $table) {
            // if FK was added, drop it first
            // $table->dropForeign(['owner_id']);
            $table->dropIndex(['id_client_quotation']);
            $table->dropColumn(['start_date', 'end_date', 'priority', 'owner_id']);
        });
    }
};

