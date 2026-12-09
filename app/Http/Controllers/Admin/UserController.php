<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        $user = User::query()->create([
            ...$validated,
            'password' => Hash::make(Str::random(64)),
            'role' => 'staff',
            'is_active' => true,
            'must_reset_password' => true,
        ]);

        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', 'Akun staf dibuat. Tautan penetapan kata sandi dikirim melalui email.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Akun Admin dikelola di luar formulir staf.');

        $validated = $request->validate([
            'is_active' => ['required', Rule::in(['0', '1'])],
        ]);

        $user->update(['is_active' => $validated['is_active'] === '1']);

        return back()->with('status', 'Status akun staf diperbarui.');
    }
}
