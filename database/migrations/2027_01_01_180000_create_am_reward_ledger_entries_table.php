<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('am_reward_ledger_entries')) {
            return;
        }

        Schema::create('am_reward_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('reward_key', 64);
            $table->string('beneficiary_type', 32);
            $table->unsignedBigInteger('beneficiary_id');
            $table->string('asset_type', 32);
            $table->string('asset_code', 64);
            $table->decimal('amount', 20, 4)->default(0);
            $table->decimal('points', 24, 4)->default(0);
            $table->char('currency_code', 3)->nullable();
            $table->timestamp('source_completed_at')->nullable();
            $table->timestamp('fully_paid_at')->nullable();
            $table->timestamp('eligible_at')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            // Prevent the same source reward from being credited twice to the
            // same typed beneficiary while allowing distinct reward keys/assets.
            $table->unique(
                ['source_type', 'source_id', 'reward_key', 'beneficiary_type', 'beneficiary_id'],
                'am_reward_ledger_source_beneficiary_unique'
            );
            $table->index(
                ['beneficiary_type', 'beneficiary_id', 'status', 'id'],
                'am_reward_ledger_beneficiary_status_idx'
            );
            $table->index(['asset_code', 'asset_type', 'currency_code'], 'am_reward_ledger_asset_idx');
        });
    }

    public function down(): void
    {
        // Reward ledger history is financial audit data and is intentionally
        // preserved during rollback. Use an approved archival procedure to retire it.
    }
};
