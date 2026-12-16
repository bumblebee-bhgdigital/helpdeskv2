<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_error_settings')) {
            return;
        }

        Schema::create('servicepoint_board_error_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('servicepoint_board_id');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->boolean('enabled')->default(false);
            $table->boolean('capture_console_errors')->default(false);
            $table->json('capture_codes')->nullable();
            $table->json('priority_mapping')->nullable();
            $table->integer('dedupe_window_hours')->default(24);
            $table->boolean('auto_create_ticket')->default(true);
            $table->boolean('include_stack_trace')->default(true);
            $table->integer('stack_trace_limit')->default(50);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('enabled', 'servicepoint_board_error_settings_enabled_index');
            $table->unique('servicepoint_board_id', 'servicepoint_board_error_settings_servicepoint_board_id_unique');
            $table->index('team_id', 'servicepoint_board_error_settings_team_id_index');

            $table->foreign('servicepoint_board_id', 'servicepoint_board_error_settings_servicepoint_board_id_foreign')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
            $table->foreign('team_id', 'servicepoint_board_error_settings_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_error_settings');
    }
};
