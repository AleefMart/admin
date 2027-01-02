<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AleefShopGradeIncentiveService
{
    /**
     * Create pending, non-cash Grade Incentive Points from an effective,
     * published rule. Beneficiaries must be resolved by the caller from the
     * trusted rank/upline graph; client-supplied chains are not accepted by API.
     */
    public function recordFromPublishedRule(
        string $sourceType,
        int $sourceId,
        float $eligibleBaseAmount,
        string $currencyCode,
        array $gradeBeneficiaries,
        array $scopeChain = [],
        ?\DateTimeInterface $at = null
    ): array {
        if ($sourceId < 1 || $eligibleBaseAmount <= 0 || ! preg_match('/^[A-Z]{3}$/', strtoupper($currencyCode))) {
            throw ValidationException::withMessages(['grade_incentive' => 'A valid source, positive eligible base and ISO currency are required.']);
        }

        $rule = app(AleefShopRewardRuleService::class)->resolve(
            'grade_incentive_points',
            $scopeChain,
            strtoupper($currencyCode),
            $at
        );
        if (! $rule || $rule->status !== 'published' || ! $rule->published_at) {
            throw new RuntimeException('An effective published Grade Incentive rule is required.');
        }

        $payload = json_decode((string) $rule->rule_payload, true) ?: [];
        $rates = $payload['grade_rates'] ?? [];
        if (! is_array($rates) || count($rates) > 10) {
            throw ValidationException::withMessages(['grade_rates' => 'Grade Incentive rules must define no more than ten grades.']);
        }

        $totalRate = array_sum(array_map('floatval', array_values($rates)));
        if ($totalRate < 0 || $totalRate > 100.0000) {
            throw ValidationException::withMessages(['grade_rates' => 'Combined Grade Incentive rate must be between 0 and 100 percent.']);
        }

        $seen = [];
        $created = [];
        foreach (array_values($gradeBeneficiaries) as $index => $beneficiary) {
            $grade = $index + 1;
            if ($grade > 10) break;

            $type = (string) ($beneficiary['type'] ?? '');
            $id = (int) ($beneficiary['id'] ?? 0);
            $rate = (float) ($rates[$grade] ?? $rates[(string) $grade] ?? 0);
            if (! in_array($type, ['customer', 'affiliate', 'reseller', 'leader'], true) || $id < 1) {
                throw ValidationException::withMessages(['grade_beneficiaries' => 'Each grade must resolve to a valid customer-side beneficiary.']);
            }
            $identity = $type.':'.$id;
            if (isset($seen[$identity])) {
                throw ValidationException::withMessages(['grade_beneficiaries' => 'The same beneficiary cannot receive multiple grades for one source event.']);
            }
            $seen[$identity] = true;
            if ($rate <= 0) continue;
            if ($rate > 100) {
                throw ValidationException::withMessages(['grade_rates' => 'A single grade rate cannot exceed 100 percent.']);
            }

            $points = round($eligibleBaseAmount * $rate / 100, 4);
            if ($points <= 0) continue;
            $key = implode(':', ['grade-incentive', $sourceType, $sourceId, 'G'.$grade, $type, $id, 'v'.$rule->id]);

            DB::table('am_reward_ledger_entries')->insertOrIgnore([
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'reward_key' => 'grade_incentive_grade_'.$grade,
                'beneficiary_type' => $type,
                'beneficiary_id' => $id,
                'asset_type' => 'progression_points',
                'asset_code' => 'GRADE_INCENTIVE_POINTS',
                'amount' => 0,
                'points' => $points,
                'currency_code' => strtoupper($currencyCode),
                'rule_version_id' => $rule->id,
                'source_completed_at' => $at ?? now(),
                'eligible_at' => $at ?? now(),
                'status' => 'pending',
                'idempotency_key' => $key,
                'source_snapshot' => json_encode([
                    'rule_version_id' => (int) $rule->id,
                    'grade' => $grade,
                    'rate_percent' => $rate,
                    'eligible_base_amount' => round($eligibleBaseAmount, 4),
                    'beneficiary' => ['type' => $type, 'id' => $id],
                    'currency_code' => strtoupper($currencyCode),
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created[] = $key;
        }

        return $created;
    }
}
