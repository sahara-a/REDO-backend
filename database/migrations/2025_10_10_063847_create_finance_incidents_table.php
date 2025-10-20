<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('finance_incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quotation_id'); // 🔁 instead of project_id
            $table->string('invoice_number')->nullable();
            $table->string('purpose')->nullable();
            $table->enum('type', ['in', 'out'])->default('in');
            $table->decimal('amount', 15, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'paid'])->default('pending');
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('quotation_id')
                ->references('id')
                ->on('client_quotations')
                ->onDelete('cascade');
        });


        Schema::table('client_quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('client_quotations', 'expected_budget')) {
                $table->decimal('expected_budget', 15, 2)->default(0);
            }
        });

    }

    public function down()
    {
        Schema::dropIfExists('finance_incidents');
        Schema::table('client_projects', function (Blueprint $table) {
            $table->dropColumn('expected_budget');
        });
    }
};
