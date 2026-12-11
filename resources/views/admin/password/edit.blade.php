@extends('layouts.app')

@section('title', 'Ubah kata sandi')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">KEAMANAN AKUN</p>
            <h1>Ubah kata sandi</h1>
            <p class="muted">Gunakan kata sandi lama untuk membuat kata sandi baru. Perubahan ini tidak memerlukan email.</p>
        </div>
    </section>
    <section class="panel password-change-panel">
        <form method="POST" action="{{ route('admin.password.update') }}" class="stack-form">
            @csrf
            @method('PUT')
            <label for="current_password">Kata sandi lama</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            @error('current_password')<span class="field-help" role="alert">{{ $message }}</span>@enderror

            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
            <span class="field-help">Minimal 12 karakter dan harus berbeda dari kata sandi lama.</span>
            @error('password')<span class="field-help" role="alert">{{ $message }}</span>@enderror

            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
            <div class="form-actions">
                <a class="button button-quiet" href="{{ route('dashboard') }}">Batal</a>
                <button class="button button-primary" type="submit">Simpan kata sandi</button>
            </div>
        </form>
    </section>
@endsection
