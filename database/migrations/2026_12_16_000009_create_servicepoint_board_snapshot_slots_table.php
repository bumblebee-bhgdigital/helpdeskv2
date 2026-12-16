<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_snapshot_slots')) {
            return;
        }

        Schema::create('servicepoint_board_snapshot_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->unsignedBigInteger('slot_id')->nullable();
            $table->string('slot_name');
            $table->integer('slot_order')->default(0);
            $table->unsignedInteger('open_tickets')->default(0);
            $table->unsignedInteger('done_tickets')->default(0);
            $table->unsignedInteger('total_tickets')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['slot_id', 'snapshot_id'], 'hbssl_slot_snap_idx');
            $table->index('snapshot_id', 'sp_hbssl_snap_fk');

            $table->foreign('slot_id', 'sp_hbssl_slot_fk')->references('id')->on('servicepoint_board_slots')->nullOnDelete();
            $table->foreign('snapshot_id', 'sp_hbssl_snap_fk')->references('id')->on('servicepoint_board_snapshots')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_snapshot_slots');
    }
};
