@extends('layouts.app')
@section('title', 'Masuk staf PBRC')
@section('content')
<main class="page"><div class="auth-panel"><span class="eyebrow">AKSES INTERNAL / PBRC</span><h1>Masuk staf.</h1><p class="muted">Gunakan akun staf yang dibuat oleh Admin untuk membuka dashboard pemeriksaan peserta.</p><form method="POST" action="{{ route('staff.login.store') }}">@csrf<label>Email staf<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus></label><label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label><button class="button lime">Masuk ke dashboard</button></form><div class="auth-links"><a href="{{ route('login') }}">Masuk sebagai peserta</a></div></div></main>
@endsection
