@extends('layouts.app')
@section('title', 'Dashboard staf PBRC')
@section('content')
<main class="page">
    <span class="eyebrow">DASHBOARD STAF / PBRC</span><h1>Pemeriksaan peserta.</h1>
    <p class="muted">Pilih event untuk membuka scanner race pack. Pastikan peserta dan BIB cocok sebelum mencatat pengambilan.</p>
    <div class="event-grid">
        @forelse($events as $event)
            <article class="event-card" style="padding:22px">
                <span class="eyebrow">{{ $event->city }} · {{ $event->event_at->locale('id')->translatedFormat('d M Y') }}</span>
                <h2>{{ $event->name }}</h2>
                <div class="info-row"><span>Tiket lunas</span><b>{{ $event->valid_ticket_count }}</b></div>
                <div class="info-row"><span>Sudah check-in</span><b>{{ $event->checked_in_count }}</b></div>
                <div class="info-row"><span>Belum check-in</span><b>{{ max(0, $event->valid_ticket_count - $event->checked_in_count) }}</b></div>
                <a class="button lime" style="margin-top:16px" href="{{ route('rpc.scan', ['event_id' => $event->id]) }}">Buka scanner event ↗</a>
                <a class="text-link" style="margin-top:14px" href="{{ route('staff.checkins', $event) }}">Lihat daftar check-in ↗</a>
            </article>
        @empty
            <div class="empty"><h2>Belum ada event untuk diperiksa.</h2><p>Event yang dipublikasikan atau sudah ditutup akan muncul di sini.</p></div>
        @endforelse
    </div>
    <form method="POST" action="{{ route('logout') }}" style="margin-top:28px">@csrf<button class="button">Keluar dari akun staf</button></form>
</main>
@endsection
