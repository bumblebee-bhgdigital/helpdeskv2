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
        Schema::create('servicepoint_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('servicepoint_board_id')->nullable()->constrained('servicepoint_boards')->nullOnDelete();
            $table->foreignId('servicepoint_board_slot_id')->nullable()->constrained('servicepoint_board_slots')->nullOnDelete();
            $table->foreignId('servicepoint_ticket_group_id')->nullable()->constrained('servicepoint_ticket_groups')->nullOnDelete();
            $table->integer('order')->default(0);
            $table->integer('slot_order')->default(0);
            
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('user_in_charge_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority')->nullable();
            $table->string('status')->nullable();
            $table->string('story_points')->nullable();

            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->enum('escalation_level', ['none', 'warning', 'escalated', 'critical', 'urgent'])->default('none');
            $table->timestamp('escalated_at')->nullable();
            $table->integer('escalation_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicepoint_tickets');
    }
};
