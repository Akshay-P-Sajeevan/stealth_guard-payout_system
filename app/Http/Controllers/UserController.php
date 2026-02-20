<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Services\PayoutService;

class UserController extends Controller
{
    protected PayoutService $service;

    public function __construct(PayoutService $service)
    {
        $this->service = $service;
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        $user = $this->service->createUser($data);

        return response()->json($user);
    }
}
