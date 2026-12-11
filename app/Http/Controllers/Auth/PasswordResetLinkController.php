<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);
        $user = User::query()->where('email', $validated['email'])->first();

        if ($user?->is_active && $user->isAdmin()) {
            Password::sendResetLink(['email' => $validated['email']]);
        }

        return back()->with(
            'status',
            'Jika email tersebut cocok dengan akun Admin yang aktif, tautan pemulihan telah dikirim. Periksa kotak masuk dan folder spam; tautan berlaku selama 60 menit. Demi keamanan, kami tidak mengungkap apakah alamat email terdaftar.',
        );
    }
}
