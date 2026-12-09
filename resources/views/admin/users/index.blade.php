@extends('layouts.app')

@section('title', 'Akun staf')

@section('content')
    <section class="page-heading"><div><p class="eyebrow">ADMINISTRASI</p><h1>Akun staf</h1><p class="muted">Setiap staf menggunakan akun pribadi. Tautan penetapan kata sandi dikirim secara aman ke email mereka.</p></div></section>
    <section class="panel form-panel">
        <h2>Tambahkan staf</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="inline-create-form">
            @csrf
            <div><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" maxlength="120" required></div>
            <div><label for="email">Email staf</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required></div>
            <button class="button button-primary" type="submit">Buat akun</button>
        </form>
    </section>
    <section class="panel table-panel">
        <div class="section-title"><div><h2>Pengguna terdaftar</h2><p class="muted">Nonaktifkan akun untuk mencabut akses pada permintaan berikutnya.</p></div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>@forelse ($users as $user)
                <tr><td data-label="Nama"><strong>{{ $user->name }}</strong></td><td data-label="Email">{{ $user->email }}</td><td data-label="Peran">{{ $user->isAdmin() ? 'Admin' : 'Staf' }}</td>
                    <td data-label="Status"><span class="status {{ $user->is_active ? 'status-issued' : 'status-cancelled' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td data-label="Aksi">@if (!$user->isAdmin())
                        <form method="POST" action="{{ route('admin.users.update', $user) }}">@csrf @method('PUT')
                            <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                            <button class="button button-quiet button-small" type="submit">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun</button>
                        </form>
                    @else <span class="muted">Dikelola sebagai Admin</span> @endif</td>
                </tr>
            @empty<tr><td colspan="5" class="empty-cell">Belum ada akun staf.</td>@endforelse</tbody>
        </table></div>
        <div class="pagination">{{ $users->links() }}</div>
    </section>
@endsection
