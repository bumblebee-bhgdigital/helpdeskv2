<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_error_occurrences')) {
            return;
        }

        Schema::create('servicepoint_error_occurrences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('servicepoint_board_id');
            $table->unsignedBigInteger('servicepoint_ticket_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('error_hash', 64);
            $table->string('exception_class')->nullable();
            $table->text('message')->nullable();
            $table->string('file')->nullable();
            $table->integer('line')->nullable();
            $table->integer('http_code')->nullable();
            $table->integer('occurrence_count')->default(1);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('sample_data')->nullable();
            $table->string('status')->default('open');
            $table->unsignedBigInteger('resolved_by_user_id')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['servicepoint_board_id', 'error_hash', 'status'], 'hd_err_occ_board_hash_status_idx');
            $table->index('error_hash', 'servicepoint_error_occurrences_error_hash_index');
            $table->index('first_seen_at', 'servicepoint_error_occurrences_first_seen_at_index');
            $table->index('http_code', 'servicepoint_error_occurrences_http_code_index');
            $table->index('last_seen_at', 'servicepoint_error_occurrences_last_seen_at_index');
            $table->index('resolved_by_user_id', 'servicepoint_error_occurrences_resolved_by_user_id_foreign');
            $table->index('servicepoint_ticket_id', 'servicepoint_error_occurrences_servicepoint_ticket_id_foreign');
            $table->index('status', 'servicepoint_error_occurrences_status_index');
            $table->index('team_id', 'servicepoint_error_occurrences_team_id_foreign');

            $table->foreign('resolved_by_user_id', 'servicepoint_error_occurrences_resolved_by_user_id_foreign')->references('id')->on('users')->nullOnDelete();
            $table->foreign('servicepoint_board_id', 'servicepoint_error_occurrences_servicepoint_board_id_foreign')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
            $table->foreign('servicepoint_ticket_id', 'servicepoint_error_occurrences_servicepoint_ticket_id_foreign')->references('id')->on('servicepoint_tickets')->nullOnDelete();
            $table->foreign('team_id', 'servicepoint_error_occurrences_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_error_occurrences');
    }
};
