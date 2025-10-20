<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up()
    {
        DB::statement('ALTER TABLE client_quotations DROP CONSTRAINT IF EXISTS client_quotations_status_check');
        DB::statement("ALTER TABLE client_quotations ADD CONSTRAINT client_quotations_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");
    }

    public function down()
    {
        DB::statement('ALTER TABLE client_quotations DROP CONSTRAINT IF EXISTS client_quotations_status_check');
        DB::statement("ALTER TABLE client_quotations ADD CONSTRAINT client_quotations_status_check CHECK (status IN ('pending', 'approved'))");
    }
};
