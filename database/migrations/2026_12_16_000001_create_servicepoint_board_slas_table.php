<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_slas')) {
            return;
        }

        Schema::create('servicepoint_board_slas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('response_time_hours')->nullable();
            $table->integer('resolution_time_hours')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('team_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index(['team_id', 'is_active'], 'servicepoint_board_slas_team_id_is_active_index');
            $table->unique('uuid', 'servicepoint_board_slas_uuid_unique');

            $table->foreign('team_id', 'servicepoint_board_slas_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_slas');
    }
};
