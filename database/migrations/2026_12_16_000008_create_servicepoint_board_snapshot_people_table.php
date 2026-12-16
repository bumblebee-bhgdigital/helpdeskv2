<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_snapshot_people')) {
            return;
        }

        Schema::create('servicepoint_board_snapshot_people', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name');
            $table->unsignedInteger('open_tickets')->default(0);
            $table->unsignedInteger('done_tickets')->default(0);
            $table->unsignedInteger('overdue_tickets')->default(0);
            $table->unsignedInteger('escalated_tickets')->default(0);
            $table->unsignedInteger('sp_open')->default(0);
            $table->unsignedInteger('sp_done')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['user_id', 'snapshot_id'], 'hbspp_user_snap_idx');
            $table->index('snapshot_id', 'sp_hbspp_snap_fk');

            $table->foreign('snapshot_id', 'sp_hbspp_snap_fk')->references('id')->on('servicepoint_board_snapshots')->cascadeOnDelete();
            $table->foreign('user_id', 'sp_hbspp_user_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_snapshot_people');
    }
};
