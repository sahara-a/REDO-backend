<?php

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
        Schema::create('progress_scopes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_client_quotation');
            $table->string('scope_name');
            $table->text('scope_description')->nullable();
            $table->string('created_by', 50)->nullable();
            $table->timestamps();

            $table->foreign('id_client_quotation')
                ->references('id')
                ->on('client_quotations')
                ->onDelete('cascade');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress_scopes');
    }
};
