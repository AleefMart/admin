<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('am_vendor_referral_payout_batches')) {
            Schema::create('am_vendor_referral_payout_batches', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->char('currency_code', 3);
                $table->string('status', 24)->default('draft');
                $table->unsignedInteger('item_count')->default(0);
                $table->decimal('total_amount', 20, 4)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('provider', 48)->nullable();
                $table->string('provider_batch_reference', 120)->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamps();
                $table->index(['country_id', 'currency_code', 'status'], 'am_vendor_ref_payout_scope_idx');
            });
        }

        if (! Schema::hasTable('am_vendor_referral_payout_items')) {
            Schema::create('am_vendor_referral_payout_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('batch_id');
                $table->unsignedBigInteger('commission_entry_id')->unique();
                $table->string('beneficiary_type', 32);
                $table->unsignedBigInteger('beneficiary_id');
                $table->decimal('amount', 20, 4);
                $table->char('currency_code', 3);
                $table->string('status', 24)->default('queued');
                $table->string('provider_reference', 120)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->json('response_snapshot')->nullable();
                $table->timestamps();
                $table->index(['batch_id', 'status'], 'am_vendor_ref_payout_item_status_idx');
                $table->index(['beneficiary_type', 'beneficiary_id'], 'am_vendor_ref_payout_beneficiary_idx');
            });
        }
    }

    public function down(): void
    {
        // Financial evidence is retained. Disable the payout workflow instead
        // of deleting payout batches, items or provider references.
    }
};
