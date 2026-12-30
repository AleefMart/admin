<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerReferralController extends Controller
{
    /**
     * Return only the authenticated customer's referral code and invitees.
     * Attribution records are created by the registration transaction.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.referrals');

        $user = $request->user();
        abort_unless(Schema::hasTable('am_referral_attributions'), 503, 'Referral attribution storage is not installed.');

        $query = DB::table('am_referral_attributions')
            ->where('referrer_type', 'customer')
            ->where('referrer_id', $user->id);

        $counts = (clone $query)->selectRaw(
            "COUNT(*) as total, SUM(status = 'registered') as registered, SUM(status = 'qualified') as qualified"
        )->first();

        $invites = (clone $query)->orderByDesc('id')
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 50));

        return response()->json([
            'referral_code' => $user->ref_code,
            'referral_link' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/register?ref=' . urlencode((string) $user->ref_code),
            'summary' => [
                'total' => (int) ($counts->total ?? 0),
                'registered' => (int) ($counts->registered ?? 0),
                'qualified' => (int) ($counts->qualified ?? 0),
            ],
            'invites' => $invites,
        ]);
    }
}
