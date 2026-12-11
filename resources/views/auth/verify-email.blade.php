@extends('layouts.app')
@section('title', 'Verifikasi email — PBRC')
@section('content')<main class="page"><div class="auth-panel"><span class="eyebrow">VERIFIKASI AKUN PESERTA</span><h1>Periksa emailmu.</h1><p class="muted">Klik tautan verifikasi yang kami kirim sebelum mendaftar lomba.</p><form method="POST" action="{{ route('verification.send') }}">@csrf<button class="button lime">Kirim ulang tautan</button></form><form method="POST" action="{{ route('logout') }}" style="margin-top:15px">@csrf<button class="text-link" style="background:none">Keluar</button></form></div></main>@endsection
