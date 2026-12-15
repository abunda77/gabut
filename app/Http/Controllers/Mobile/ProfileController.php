<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Formulir profil versi mobile.
     */
    public function edit(Request $request): View
    {
        return view('mobile.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Perbarui nama dan email pengguna (email berubah → verifikasi direset).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('status', 'Profil diperbarui.');
    }

    /**
     * Kirim ulang email verifikasi (hanya untuk user MustVerifyEmail yang belum verifikasi).
     */
    public function resendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof MustVerifyEmail) {
            return back();
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
