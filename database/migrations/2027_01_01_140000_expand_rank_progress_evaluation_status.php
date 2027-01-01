<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('am_rank_progress_snapshots')
            && Schema::hasColumn('am_rank_progress_snapshots', 'evaluation_status')) {
            Schema::table('am_rank_progress_snapshots', function (Blueprint $table): void {
                // Workflow states include eligible_for_verification (24 chars).
                // Keep headroom for future explicit states without truncation.
                $table->string('evaluation_status', 40)->default('in_progress')->change();
            });
        }
    }

    public function down(): void
    {
        // Do not narrow the column: existing audit snapshots may contain
        // longer workflow states and must remain readable.
    }
};
