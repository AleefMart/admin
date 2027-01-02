<?php

declare(strict_types=1);

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;
use RuntimeException;

class VendorReferralPayoutService
{
    /**
     * Build a draft payout batch from released, unpaid referral commissions.
     * Country and currency are mandatory grouping boundaries.
     */
    public function createDraftBatch(string $currencyCode, ?int $countryId, int $actorId): int
    {
        $currencyCode = strtoupper(trim($currencyCode));
        if (! preg_match('/^[A-Z]{3}$/', $currencyCode) || $actorId < 1) {
            throw ValidationException::withMessages(['payout' => 'A valid currency and actor are required.']);
        }

        return DB::transaction(function () use ($currencyCode, $countryId, $actorId) {
            $entries = DB::table('am_commission_ledger_entries')
                ->where('commission_type', 'vendor_referral')
                ->where('status', 'released')
                ->where('currency_code', $currencyCode)
                ->when($countryId, fn ($q) => $q->where('country_id', $countryId))
                ->whereNotExists(function ($q) {
                    $q->selectRaw('1')->from('am_vendor_referral_payout_items as pi')
                        ->whereColumn('pi.commission_entry_id', 'am_commission_ledger_entries.id');
                })
                ->orderBy('id')->lockForUpdate()->get();

            if ($entries->isEmpty()) {
                throw new RuntimeException('No released, unpaid vendor referral commissions are available for this payout scope.');
            }

            $batchId = DB::table('am_vendor_referral_payout_batches')->insertGetId([
                'country_id' => $countryId,
                'country_code' => $entries->first()->country_code,
                'currency_code' => $currencyCode,
                'status' => 'draft',
                'item_count' => $entries->count(),
                'total_amount' => round((float) $entries->sum('commission_amount'), 4),
                'created_by' => $actorId,
                'snapshot' => json_encode(['commission_entry_ids' => $entries->pluck('id')->all()], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($entries as $entry) {
                DB::table('am_vendor_referral_payout_items')->insert([
                    'batch_id' => $batchId,
                    'commission_entry_id' => $entry->id,
                    'beneficiary_type' => $entry->beneficiary_type,
                    'beneficiary_id' => $entry->beneficiary_id,
                    'amount' => $entry->commission_amount,
                    'currency_code' => $entry->currency_code,
                    'status' => 'queued',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $this->audit('vendor_referral.payout.draft_created', 'vendor_referral_payout_batch', $batchId, $actorId, [
                'status' => 'draft', 'item_count' => $entries->count(), 'total_amount' => (float) $entries->sum('commission_amount'),
                'currency_code' => $currencyCode, 'country_id' => $countryId,
            ]);

            return (int) $batchId;
        });
    }

    /** Finance maker-checker approval. Batch creator cannot approve it. */
    public function approveBatch(int $batchId, int $actorId, string $reason): void
    {
        if ($actorId < 1 || trim($reason) === '') {
            throw ValidationException::withMessages(['approval' => 'An approver and reason are required.']);
        }

        DB::transaction(function () use ($batchId, $actorId, $reason) {
            $batch = DB::table('am_vendor_referral_payout_batches')->where('id', $batchId)->lockForUpdate()->first();
            if (! $batch || $batch->status !== 'draft') throw new RuntimeException('Only a draft payout batch can be approved.');
            if ((int) $batch->created_by === $actorId) throw new RuntimeException('Payout batch creator cannot approve the same batch.');
            $items = DB::table('am_vendor_referral_payout_items')->where('batch_id', $batchId)->lockForUpdate()->get();
            if ($items->isEmpty() || $items->count() !== (int) $batch->item_count) throw new RuntimeException('Payout batch item count is inconsistent.');
            foreach ($items as $item) {
                $entry = DB::table('am_commission_ledger_entries')->where('id', $item->commission_entry_id)->lockForUpdate()->first();
                if (! $entry || $entry->status !== 'released' || (float) $entry->commission_amount !== (float) $item->amount) {
                    throw new RuntimeException('Payout batch contains a commission that is no longer released or does not match its snapshot.');
                }
            }
            DB::table('am_vendor_referral_payout_batches')->where('id', $batchId)->update([
                'status' => 'approved', 'approved_by' => $actorId, 'approved_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit('vendor_referral.payout.approved', 'vendor_referral_payout_batch', $batchId, $actorId, [
                'status' => 'approved', 'reason' => trim($reason),
            ]);
        });
    }

    /**
     * Confirm a completed external payout. This does not initiate a bank
     * transfer; only a verified provider/finance callback may call this method.
     */
    public function confirmPaid(int $batchId, int $actorId, string $provider, string $providerReference, array $response = []): int
    {
        if ($actorId < 1 || trim($provider) === '' || trim($providerReference) === '') {
            throw ValidationException::withMessages(['payout' => 'Actor, provider and provider reference are required.']);
        }

        return DB::transaction(function () use ($batchId, $actorId, $provider, $providerReference, $response) {
            $batch = DB::table('am_vendor_referral_payout_batches')->where('id', $batchId)->lockForUpdate()->first();
            if (! $batch || $batch->status !== 'approved') throw new RuntimeException('Only an approved payout batch can be marked paid.');
            if ((int) $batch->approved_by === $actorId) throw new RuntimeException('Payout approver cannot confirm their own payout.');
            $items = DB::table('am_vendor_referral_payout_items')->where('batch_id', $batchId)->lockForUpdate()->get();
            foreach ($items as $item) {
                $entry = DB::table('am_commission_ledger_entries')->where('id', $item->commission_entry_id)->lockForUpdate()->first();
                if (! $entry || $entry->status !== 'released') throw new RuntimeException('A payout commission is no longer eligible.');
                DB::table('am_commission_ledger_entries')->where('id', $entry->id)->update([
                    'status' => 'paid', 'updated_at' => now(),
                ]);
                DB::table('am_vendor_referral_payout_items')->where('id', $item->id)->update([
                    'status' => 'paid', 'provider_reference' => trim($providerReference),
                    'paid_at' => now(), 'response_snapshot' => json_encode($response, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
            DB::table('am_vendor_referral_payout_batches')->where('id', $batchId)->update([
                'status' => 'paid', 'provider' => trim($provider),
                'provider_batch_reference' => trim($providerReference),
                'completed_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit('vendor_referral.payout.paid', 'vendor_referral_payout_batch', $batchId, $actorId, [
                'status' => 'paid', 'provider' => trim($provider), 'provider_reference' => trim($providerReference),
                'item_count' => $items->count(),
            ]);
            return $items->count();
        });
    }

    private function audit(string $action, string $subjectType, int $subjectId, int $actorId, array $snapshot): void
    {
        DB::table('am_reward_audit_logs')->insert([
            'actor_type' => 'admin', 'actor_id' => $actorId, 'action' => $action,
            'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'before_snapshot' => null, 'after_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'reason' => $snapshot['reason'] ?? null, 'created_at' => now(),
        ]);
    }
}
