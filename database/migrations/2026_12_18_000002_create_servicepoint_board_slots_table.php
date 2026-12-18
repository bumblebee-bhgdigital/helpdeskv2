<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_slots')) {
            return;
        }

        // Spalten eines Boards (zwischen „Backlog / Inbox“ und „Erledigt“)
        Schema::create('servicepoint_board_slots', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('servicepoint_board_id');
            $table->string('name');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique('uuid', 'sp_board_slots_uuid_unique');
            $table->index(['servicepoint_board_id', 'order'], 'sp_board_slots_board_order_idx');

            $table->foreign('servicepoint_board_id', 'sp_board_slots_board_fk')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_slots');
    }
};
