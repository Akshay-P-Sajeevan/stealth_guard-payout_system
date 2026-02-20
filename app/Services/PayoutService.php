<?php

namespace App\Services;

use App\Models\Payout;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PayoutService
{
    private array $levels = [
        1 => 0.10,
        2 => 0.05,
        3 => 0.03,
        4 => 0.02,
        5 => 0.01,
    ];

    public function createUser(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        $user->load('parent');

        return $user;
    }

    public function recordSale(User $user, float $amount): Sale
    {
        return DB::transaction(function () use ($user, $amount) {
            $sale = Sale::create([
                'user_id' => $user->id,
                'amount' => $amount,
            ]);

            $current = $user->parent;
            $level = 1;

            while ($current && $level <= 5) {
                $rate = $this->levels[$level] ?? 0;
                $commission = round($amount * $rate, 2);

                if ($commission > 0) {
                    Payout::create([
                        'sale_id' => $sale->id,
                        'user_id' => $current->id,
                        'level' => $level,
                        'commission_amount' => $commission,
                    ]);

                    $current->increment('commission_balance', $commission);
                }

                $current = $current->parent;
                $level++;
            }

            return $sale;
        });
    }
}

