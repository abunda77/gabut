<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Octane\Octane;

final class DashboardSummary
{
    /**
     * Ringkasan dashboard yang dipakai versi desktop dan mobile.
     *
     * @return array{
     *     firstName: string,
     *     greeting: string,
     *     passkeyCount: int,
     *     lastPasskeyUsed: Carbon|null,
     *     checks: array{email: bool, two_factor: bool, passkeys: bool},
     *     completed: int,
     *     total: int,
     *     pending: int,
     *     octaneInstalled: bool
     * }
     */
    public function for(User $user): array
    {
        $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

        $greeting = match (true) {
            now()->hour < 12 => 'Good morning',
            now()->hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        $passkeys = $user->passkeys()->get();
        $passkeyCount = $passkeys->count();
        $lastPasskeyUsed = $passkeys->max('last_used_at');

        $checks = [
            'email' => $user->email_verified_at !== null,
            'two_factor' => $user->two_factor_confirmed_at !== null,
            'passkeys' => $passkeyCount > 0,
        ];

        $completed = count(array_filter($checks));
        $total = count($checks);
        $pending = $total - $completed;
        $octaneInstalled = class_exists(Octane::class);

        return [
            'firstName' => $firstName,
            'greeting' => $greeting,
            'passkeyCount' => $passkeyCount,
            'lastPasskeyUsed' => $lastPasskeyUsed,
            'checks' => $checks,
            'completed' => $completed,
            'total' => $total,
            'pending' => $pending,
            'octaneInstalled' => $octaneInstalled,
        ];
    }
}
