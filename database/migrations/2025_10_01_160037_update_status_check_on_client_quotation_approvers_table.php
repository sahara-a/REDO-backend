<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        DB::statement('ALTER TABLE client_quotation_approvers DROP CONSTRAINT IF EXISTS client_quotation_approvers_status_check');
        DB::statement("ALTER TABLE client_quotation_approvers ADD CONSTRAINT client_quotation_approvers_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");
    }

    public function down()
    {
        DB::statement('ALTER TABLE client_quotation_approvers DROP CONSTRAINT IF EXISTS client_quotation_approvers_status_check');
        DB::statement("ALTER TABLE client_quotation_approvers ADD CONSTRAINT client_quotation_approvers_status_check CHECK (status IN ('pending', 'approved'))");
    }
};

