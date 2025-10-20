<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        if (!Schema::hasTable('client_quotation_approvers')) {
        Schema::create('client_quotation_approvers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quotation_id'); // links to client_quotations
            $table->unsignedBigInteger('user_id'); // approver or notifier user
            $table->enum('type', ['approver', 'notifier']); // role in the flow
            $table->enum('status', ['pending', 'approved', 'declined'])->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamp('actioned_at')->nullable();
            $table->timestamps();

            $table->foreign('quotation_id')->references('id')->on('client_quotations')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_quotation_approvers');
    }
};
