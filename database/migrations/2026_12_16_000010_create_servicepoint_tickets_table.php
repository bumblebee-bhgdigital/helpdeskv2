<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_tickets')) {
            return;
        }

        Schema::create('servicepoint_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('servicepoint_board_id')->nullable();
            $table->unsignedBigInteger('servicepoint_board_slot_id')->nullable();
            $table->unsignedBigInteger('servicepoint_ticket_group_id')->nullable();
            $table->integer('order')->default(0);
            $table->integer('slot_order')->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('user_in_charge_id')->nullable();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->json('dod')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority')->nullable();
            $table->string('story_points')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->enum('escalation_level', ['none', 'warning', 'escalated', 'critical', 'urgent'])->default('none');
            $table->timestamp('escalated_at')->nullable();
            $table->integer('escalation_count')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamp('locked_at')->nullable();
            $table->unsignedBigInteger('locked_by_user_id')->nullable();

            $table->index('is_locked', 'servicepoint_tickets_is_locked_idx');
            $table->index('locked_by_user_id', 'servicepoint_tickets_locked_by_user_id_foreign');
            $table->index('servicepoint_board_id', 'servicepoint_tickets_servicepoint_board_id_foreign');
            $table->index('servicepoint_board_slot_id', 'servicepoint_tickets_servicepoint_board_slot_id_foreign');
            $table->index('servicepoint_ticket_group_id', 'servicepoint_tickets_servicepoint_ticket_group_id_foreign');
            $table->index(['team_id', 'last_viewed_at'], 'servicepoint_tickets_team_last_viewed_idx');
            $table->index('user_id', 'servicepoint_tickets_user_id_foreign');
            $table->unique('uuid', 'servicepoint_tickets_uuid_unique');

            $table->foreign('locked_by_user_id', 'servicepoint_tickets_locked_by_user_id_foreign')->references('id')->on('users')->nullOnDelete();
            $table->foreign('servicepoint_board_id', 'servicepoint_tickets_servicepoint_board_id_foreign')->references('id')->on('servicepoint_boards')->nullOnDelete();
            $table->foreign('servicepoint_board_slot_id', 'servicepoint_tickets_servicepoint_board_slot_id_foreign')->references('id')->on('servicepoint_board_slots')->nullOnDelete();
            $table->foreign('servicepoint_ticket_group_id', 'servicepoint_tickets_servicepoint_ticket_group_id_foreign')->references('id')->on('servicepoint_ticket_groups')->nullOnDelete();
            $table->foreign('team_id', 'servicepoint_tickets_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
            $table->foreign('user_id', 'servicepoint_tickets_user_id_foreign')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_tickets');
    }
};
