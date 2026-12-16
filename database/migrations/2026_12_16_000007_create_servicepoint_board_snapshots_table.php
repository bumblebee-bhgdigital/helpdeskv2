<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_snapshots')) {
            return;
        }

        Schema::create('servicepoint_board_snapshots', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('servicepoint_board_id');
            $table->dateTime('taken_at');
            $table->date('taken_on');
            $table->string('trigger', 32)->default('cron');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedTinyInteger('health_score')->nullable();
            $table->string('health_color', 16)->nullable();
            $table->string('worst_axis', 32)->nullable();
            $table->json('axis_scores')->nullable();
            $table->unsignedTinyInteger('confidence_score')->default(0);
            $table->string('confidence_reason')->nullable();
            $table->json('frozen_context')->nullable();
            $table->unsignedBigInteger('prev_snapshot_id')->nullable();
            $table->integer('delta_health_score')->nullable();
            $table->dateTime('last_movement_at')->nullable();
            $table->unsignedInteger('tickets_total')->default(0);
            $table->unsignedInteger('tickets_open')->default(0);
            $table->unsignedInteger('tickets_done')->default(0);
            $table->unsignedInteger('tickets_overdue')->default(0);
            $table->unsignedInteger('tickets_with_due_date')->default(0);
            $table->unsignedInteger('tickets_escalated')->default(0);
            $table->unsignedInteger('tickets_critical')->default(0);
            $table->unsignedInteger('escalations_total_lifetime')->default(0);
            $table->unsignedInteger('story_points_total')->default(0);
            $table->unsignedInteger('story_points_open')->default(0);
            $table->unsignedInteger('story_points_done')->default(0);
            $table->boolean('has_sla')->default(false);
            $table->unsignedInteger('sla_response_hours')->nullable();
            $table->unsignedInteger('sla_resolution_hours')->nullable();
            $table->unsignedInteger('tickets_breaching_resolution')->default(0);
            $table->unsignedInteger('active_users_count')->default(0);
            $table->unsignedInteger('unassigned_tickets')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['servicepoint_board_id', 'taken_on'], 'hbs_board_day_uniq');
            $table->index(['servicepoint_board_id', 'taken_at'], 'hbs_board_taken_idx');
            $table->index('taken_at', 'hbs_taken_idx');
            $table->index(['team_id', 'taken_at'], 'hbs_team_taken_idx');
            $table->unique('uuid', 'servicepoint_board_snapshots_uuid_unique');
            $table->index('prev_snapshot_id', 'sp_hbs_prev_fk');

            $table->foreign('team_id', 'servicepoint_board_snapshots_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
            $table->foreign('servicepoint_board_id', 'sp_hbs_board_fk')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
            $table->foreign('prev_snapshot_id', 'sp_hbs_prev_fk')->references('id')->on('servicepoint_board_snapshots')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_snapshots');
    }
};
