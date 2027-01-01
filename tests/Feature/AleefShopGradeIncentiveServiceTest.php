<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\AleefShopGradeIncentiveService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AleefShopGradeIncentiveServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ten_grade_incentive_posts_pending_progression_points_idempotently(): void
    {
        $this->assertTrue(DB::table('am_reward_programs')->where('program_key', 'grade_incentive_points')->exists());

        $ruleId = DB::table('am_reward_rule_versions')->insertGetId([
            'rule_identity' => hash('sha256', 'grade-incentive-global-test'),
            'program_key' => 'grade_incentive_points',
            'scope_type' => 'global',
            'scope_id' => 0,
            'version' => 1,
            'status' => 'published',
            'rule_payload' => json_encode(['grade_rates' => [
                1 => 10, 2 => 7, 3 => 5, 4 => 4, 5 => 3,
                6 => 2.5, 7 => 2, 8 => 1.5, 9 => 1, 10 => 0.5,
            ]], JSON_THROW_ON_ERROR),
            'change_reason' => 'Automated test fixture',
            'effective_at' => now()->subMinute(),
            'created_by' => 1,
            'published_by' => 2,
            'published_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $beneficiaries = [];
        for ($grade = 1; $grade <= 10; $grade++) {
            $beneficiaries[] = ['type' => 'affiliate', 'id' => 8100 + $grade];
        }

        $service = app(AleefShopGradeIncentiveService::class);
        $first = $service->recordFromPublishedRule(
            'order', 880001, 1000, 'AED', $beneficiaries, [['type' => 'global', 'id' => 0]]
        );
        $again = $service->recordFromPublishedRule(
            'order', 880001, 1000, 'AED', $beneficiaries, [['type' => 'global', 'id' => 0]]
        );

        $this->assertCount(10, $first);
        $this->assertCount(10, $again);
        $this->assertSame(10, DB::table('am_reward_ledger_entries')
            ->where('source_type', 'order')->where('source_id', 880001)->count());
        $this->assertSame(10, DB::table('am_reward_ledger_entries')
            ->where('source_id', 880001)->where('status', 'pending')->count());
        $this->assertSame('progression_points', DB::table('am_reward_ledger_entries')
            ->where('source_id', 880001)->value('asset_type'));
        $this->assertEquals(365.0, (float) DB::table('am_reward_ledger_entries')
            ->where('source_id', 880001)->sum('points'));
        $this->assertSame($ruleId, (int) DB::table('am_reward_ledger_entries')
            ->where('source_id', 880001)->value('rule_version_id'));
    }
}
