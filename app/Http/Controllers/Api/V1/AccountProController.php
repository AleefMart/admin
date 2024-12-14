<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AccountProService;
use Exception;
use Illuminate\Http\Request;

class AccountProController extends Controller
{

    private $proService;
    public function __construct()
    {
        $this->proService = new AccountProService(auth('api')->user());
    }
    public function upgradeAccount(Request $request)
    {
        try {
            $response = $this->proService->convertToProAccount();

            if (isset($response['error'])) {
                return response()->json($response, 422);
            }

            return response()->json($response);
        } catch (Exception $ex) {
            logs()->error('Failed to upgrade account', [$ex]);

            return response()->json(['message' => 'something went wrong on server']);
        }
    }

    public function getList(Request $request)
    {
        $response = $this->proService->getAccountProRelatedCoinTransactions();

        return $response;
    }

    public function getStatus(Request $request)
    {
        return $this->proService->getProAccountStatus();
    }
}
