<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicepoint_tickets', function (Blueprint $table) {
            $table->timestamp('last_viewed_at')->nullable()->after('updated_at');
            $table->index(['team_id', 'last_viewed_at'], 'servicepoint_tickets_team_last_viewed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('servicepoint_tickets', function (Blueprint $table) {
            $table->dropIndex('servicepoint_tickets_team_last_viewed_idx');
            $table->dropColumn('last_viewed_at');
        });
    }
};
