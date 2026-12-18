@extends('layouts.app', ['title' => 'Ubah kata sandi'])

@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('dashboard') }}">← Kembali ke portal</a><div class="eyebrow">Akun</div><h1>Ubah kata sandi</h1><p class="muted">Masukkan kata sandi yang sedang kamu pakai, lalu buat kata sandi baru.</p></div></div>
<form method="POST" action="{{ route('account.password.update') }}" class="admin-form account-form">
    @csrf @method('PUT')
    <section class="panel form-panel"><div class="panel-heading"><div><h2>Keamanan akun</h2><p>Masuk sebagai <strong>{{ auth()->user()->username }}</strong>. Kata sandi baru minimal 8 karakter dan harus berbeda dari yang lama.</p></div><span class="step-number">01</span></div>
        <div class="form-grid">
            <label>Kata sandi saat ini<input type="password" name="current_password" required autocomplete="current-password" autofocus><small>Lupa kata sandi? Hubungi Superadmin untuk mengaturnya ulang.</small></label>
            <span aria-hidden="true"></span>
            <label>Kata sandi baru<input type="password" name="password" required minlength="8" autocomplete="new-password"><small>Minimal 8 karakter.</small></label>
            <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        </div>
        <div class="form-actions"><a class="button button-quiet" href="{{ route('dashboard') }}">Batal</a><button class="button button-primary" type="submit">Simpan kata sandi <span aria-hidden="true">→</span></button></div>
    </section>
</form>
@endsection
