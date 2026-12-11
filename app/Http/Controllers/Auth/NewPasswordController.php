<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user?->is_active || ! $user->isAdmin()) {
            return back()->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan pemulihan baru untuk melanjutkan.']);
        }

        $status = Password::reset($validated, function ($user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'must_reset_password' => false,
            ])->setRememberToken(Str::random(60));

            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan pemulihan baru untuk melanjutkan.']);
    }
}
