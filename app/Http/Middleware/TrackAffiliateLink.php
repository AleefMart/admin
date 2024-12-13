<?php

namespace App\Http\Middleware;

use App\Models\AffiliateLink;
use App\Models\AffiliateTracking;
use Closure;
use App\Models\Item;
use App\Services\DeviceTrackingService;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliateLink
{

    private function getTrackingIdentifier()
    {
        // Try cookie tracking first
        $trackingIdentifier = request()->cookie('guest_token');

        // If no cookie, fallback to session
        if (!$trackingIdentifier) {
            $trackingIdentifier = Session::get('guest_token');
        }

        // Generate new tracking ID if none exists
        if (!$trackingIdentifier) {
            $trackingIdentifier = Str::uuid()->toString();
            // Set both cookie and session for redundancy
            Cookie::queue('guest_token', $trackingIdentifier, 60 * 24 * 30);
            Session::put('guest_token', $trackingIdentifier);
        }

        return $trackingIdentifier;
    }

    private function sendResponseWithCookie(Closure $next, Request $request, string $trackingIdentifier)
    {

        return $next($request)->withCookie(cookie()->forever('guest_token', $trackingIdentifier));
    }
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {


        try {
            $itemId = $request->id;
            $code = $request->query('code');
            $userId = auth('api')->user()?->id;

            $item = Item::query()
                ->where('id', $itemId)
                ->orWhere('slug', $itemId)
                ->first();

            if (!$item) {
                return response()->json([
                    'errors' => 'Invalid Item'
                ], 403);
            }

            $trackingIdentifier = $this->getTrackingIdentifier();

            if (!$code) {
                return  $this->sendResponseWithCookie($next, $request, $trackingIdentifier);
            }


            $affiliateLink = AffiliateLink::query()
                ->where('code', $code)
                ->active()
                ->where('item_id', $item->id)
                ->first();

            if (!$affiliateLink)
                return  $this->sendResponseWithCookie($next, $request, $trackingIdentifier);

            $deviceTrackingService = new DeviceTrackingService;
            $trackingInfo = $deviceTrackingService->collectTrackingInfo($request);

            $existingTracking = AffiliateTracking::findByIdentifier($userId, $trackingIdentifier)
                ->where('item_id', $item->id)
                ->where('affiliate_link_id', $affiliateLink->id)
                ->where('converted', 0)
                ->whereNull('converted_at')
                ->first();

            if ($existingTracking) {
                if ($userId) {
                    $existingTracking->user_id = $userId;
                }
                $existingTracking->tracking_identifier = $trackingIdentifier;
                $existingTracking->visited_at = now();
                $existingTracking->ip_address = $trackingInfo['ip_address'];
                $existingTracking->user_agent = $trackingInfo['user_agent'];
                $existingTracking->referrer = $trackingInfo['referrer'];
                $existingTracking->device_type = $trackingInfo['device_type'];
                $existingTracking->device_details = $trackingInfo['device_details'];
                $existingTracking->save();
                return  $this->sendResponseWithCookie($next, $request, $trackingIdentifier);
            }

            AffiliateTracking::create([
                'affiliate_link_id' => $affiliateLink->id,
                'item_id' => $item->id,
                'user_id' => $userId,
                'visited_at' => now(),
                'tracking_identifier' => $trackingIdentifier,
                'ip_address' => $trackingInfo['ip_address'],
                'user_agent' => $trackingInfo['user_agent'],
                'referrer' => $trackingInfo['referrer'],
                'device_type' => $trackingInfo['device_type'],
                'device_details' => $trackingInfo['device_details'],
            ]);

            $affiliateLink->increment('total_view');

            return  $this->sendResponseWithCookie($next, $request, $trackingIdentifier);
        } catch (Exception $ex) {

            logs()->error('Failed to track Tracking', [$ex]);
        }

        return  $this->sendResponseWithCookie($next, $request, $trackingIdentifier);
    }
}