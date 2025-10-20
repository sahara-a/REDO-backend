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
        if (!Schema::hasTable('client_quotations')) {
        Schema::create('client_quotations', function (Blueprint $table) {
            $table->id();

            // Links to client and project
            $table->unsignedBigInteger('client_id');
            $table->foreign('client_id')
                  ->references('id')
                  ->on('clients')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            $table->unsignedBigInteger('project_id');
            $table->foreign('project_id')
                  ->references('id')
                  ->on('client_projects')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');

            // File details (name + storage path)
            $table->string('file_name');
            $table->string('file_path'); // storage path or Google Drive ID
            $table->string('mime_type')->nullable();
            $table->bigInteger('file_size')->nullable(); // in bytes

            // Status tracking
            $table->enum('status', ['pending', 'approved', 'declined'])->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('declined_at')->nullable();

            // User who uploaded the file
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->foreign('uploaded_by')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');

            $table->timestamps();
        });
    }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_quotations');
    }
};
