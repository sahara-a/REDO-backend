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
        Schema::create('progress_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_scope');
            $table->string('task_name');
            $table->text('task_description')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'delayed'])->default('pending');
            $table->string('created_by', 50)->nullable();
            $table->string('assigned_by', 50)->nullable();
            $table->string('assigned_to', 50)->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->integer('progress_percentage')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('id_scope')
                ->references('id')
                ->on('progress_scopes')
                ->onDelete('cascade');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress_tasks');
    }
};
