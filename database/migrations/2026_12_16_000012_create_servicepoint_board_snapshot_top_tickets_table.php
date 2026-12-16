<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_snapshot_top_tickets')) {
            return;
        }

        Schema::create('servicepoint_board_snapshot_top_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->unsignedBigInteger('ticket_id')->nullable();
            $table->uuid('ticket_uuid')->nullable();
            $table->string('ticket_title', 500);
            $table->dateTime('due_date')->nullable();
            $table->dateTime('ticket_created_at')->nullable();
            $table->boolean('is_overdue')->default(false);
            $table->unsignedInteger('postpone_count')->default(0);
            $table->string('priority', 16)->nullable();
            $table->string('escalation_level', 16)->nullable();
            $table->unsignedInteger('escalation_count')->default(0);
            $table->string('story_points', 8)->nullable();
            $table->unsignedBigInteger('user_in_charge_id')->nullable();
            $table->string('user_in_charge_name')->nullable();
            $table->unsignedTinyInteger('rank');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['snapshot_id', 'rank'], 'hbstt_snap_rank_idx');
            $table->index(['ticket_id', 'snapshot_id'], 'hbstt_ticket_snap_idx');
            $table->index('user_in_charge_id', 'sp_hbstt_user_fk');

            $table->foreign('snapshot_id', 'sp_hbstt_snap_fk')->references('id')->on('servicepoint_board_snapshots')->cascadeOnDelete();
            $table->foreign('ticket_id', 'sp_hbstt_ticket_fk')->references('id')->on('servicepoint_tickets')->nullOnDelete();
            $table->foreign('user_in_charge_id', 'sp_hbstt_user_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_snapshot_top_tickets');
    }
};
