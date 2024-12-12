<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AffiliateLinkList;
use App\Http\Resources\AffiliateTrackingResourceCollection;
use App\Models\AffiliateLink;
use App\Models\AffiliateTracking;
use App\Models\Item;
use App\Services\AffiliateService;
use Illuminate\Http\Request;

class AffiliateLinkController extends Controller
{
    public function __construct(public AffiliateService $affiliateService) {}
    public function generateLink(Request $request)
    {
        $request->validate([
            'item_id' => 'required'
        ]);

        $item = Item::query()
            ->where('id', $request->item_id)
            ->orWhere('slug', $request->item_id)
            ->active()
            ->first();

        if (!$item) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $result = $this->affiliateService->generateAffiliateLink($item, $request->user());

        if (isset($result['success'])) {
            return response()->json($result);
        }

        if (isset($result['error']) && $result['code'] < 500)
            return response()->json($result, $result['code']);

        return response()->json(['message' => 'something went wrong on server'], 500);
    }

    public function getList(Request $request)
    {

        $user = $request->user();

        $list = AffiliateLink::query()
            ->with([
                'item' => function ($query) {
                    $query->select('id', 'name', 'slug', 'image', 'store_id')
                        ->with('store');
                }
            ])
            ->where('user_id', $user->id)
            ->get();

        return AffiliateLinkList::collection($list);
    }

    public function getLinkDetails($affiliateLinkId, Request $request)
    {
        $user = $request->user();

        $affiliateLink = AffiliateLink::query()
            ->where('id', $affiliateLinkId)
            ->where('user_id', $user->id)
            ->first();

        if (!$affiliateLink || $user->id !== $affiliateLink->user_id)
            return response()->json(['error' => true, 'message' => 'Not found any affiliate link'], 404);

        $trackings = AffiliateTracking::query()
            ->with('orderDetails:id,price,affiliate_tracking_id,affiliate_commission,quantity')
            ->where('affiliate_link_id', $affiliateLink->id)
            ->where('converted', 1)
            ->orderBy('converted_at')
            ->paginate(12);

        return AffiliateTrackingResourceCollection::collection($trackings);
    }

    public function trackLink()
    {
        return response()->json();
    }
}