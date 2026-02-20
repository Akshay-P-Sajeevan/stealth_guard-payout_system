<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\User;
use App\Services\PayoutService;

class SaleController extends Controller
{
    protected PayoutService $service;

    public function __construct(PayoutService $service)
    {
        $this->service = $service;
    }

    public function store(StoreSaleRequest $request)
    {
        $data = $request->validated();
        $user = User::findOrFail($data['user_id']);

        $sale = $this->service->recordSale($user, (float) $data['amount']);

        return response()->json($sale->load('user', 'payouts.user'));
    }
}
