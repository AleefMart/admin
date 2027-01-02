<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerRewardController extends Controller
{
    /**
     * Read-only reward ledger view scoped to the authenticated beneficiary.
     * No caller-supplied customer ID is accepted.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rewards');

        abort_unless(Schema::hasTable('am_reward_ledger_entries'), 503, 'Reward ledger storage is not installed.');

        $userId = (int) $request->user()->id;
        $base = DB::table('am_reward_ledger_entries')
            ->where('beneficiary_type', 'customer')
            ->where('beneficiary_id', $userId);

        $summary = (clone $base)->selectRaw(
            "asset_code, asset_type, currency_code, status, SUM(amount) as amount_total, SUM(points) as points_total, COUNT(*) as entries"
        )->groupBy('asset_code', 'asset_type', 'currency_code', 'status')->get();

        $entries = (clone $base)
            ->select([
                'id', 'reward_key', 'asset_type', 'asset_code', 'amount', 'points',
                'currency_code', 'status', 'source_completed_at', 'fully_paid_at',
                'eligible_at', 'released_at', 'reversed_at', 'created_at',
            ])
            ->orderByDesc('id')
            ->paginate(min(max((int) $request->input('per_page', 20), 1), 50));

        return response()->json([
            'summary' => $summary,
            'entries' => $entries,
        ]);
    }
}
