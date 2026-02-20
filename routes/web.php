<?php

use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $users = User::with('parent')->orderBy('id')->get();
    $lastSale = Sale::with(['payouts.user'])->latest()->first();

    return view('app', ['users' => $users, 'lastSale' => $lastSale]);
});

Route::post('/users', [UserController::class, 'store']);
Route::post('/sales', [SaleController::class, 'store']);
