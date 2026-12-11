@extends('layouts.app')
@section('title', 'Event lari — PBRC')
@section('content')
<main class="page">
    <div class="page-heading"><span class="eyebrow">KALENDER / EVENT RESMI PBRC</span><h1>Temukan tantanganmu.</h1><p>Daftar event lari PBRC di Papua. Pilih kota, bulan, dan jarak yang sesuai.</p></div>
    <form class="filters" method="GET" action="{{ route('events.index') }}">
        <label>Kota<select name="city"><option value="">Semua kota</option>@foreach($cities as $city)<option value="{{ $city }}" @selected(request('city')===$city)>{{ $city }}</option>@endforeach</select></label>
        <label>Bulan<select name="month"><option value="">Semua bulan</option>@foreach(range(1,12) as $month)<option value="{{ $month }}" @selected((string)request('month')===(string)$month)>{{ \Illuminate\Support\Carbon::create()->month($month)->locale('id')->translatedFormat('F') }}</option>@endforeach</select></label>
        <label>Jarak<select name="distance"><option value="">Semua jarak</option>@foreach(['5K','10K','21K','42K'] as $distance)<option @selected(request('distance')===$distance)>{{ $distance }}</option>@endforeach</select></label>
        <label>Status<select name="status"><option value="">Semua event</option><option value="upcoming" @selected(request('status')==='upcoming')>Akan datang</option><option value="archive" @selected(request('status')==='archive')>Arsip</option></select></label>
        <button class="button small" style="align-self:end">Terapkan filter</button><a class="text-link" style="align-self:end" href="{{ route('events.index') }}">Reset</a>
    </form>
    @if($events->isEmpty())<div class="empty"><h2>Event tidak ditemukan.</h2><p>Coba ubah filter atau lihat lagi nanti.</p><a class="button lime" href="{{ route('events.index') }}">Reset filter</a></div>@else
<div class="event-grid">@foreach($events as $event)<article class="event-card"><a class="event-photo" href="{{ route('events.show', $event->slug) }}"><img src="{{ $event->cover_url ?: 'https://images.hostinger.com/934763cd-1bb5-4127-828f-2e656810a2e7/7b061e7d-7199-4777-a3a2-366b6718af2f.png' }}" alt="{{ $event->name }}"><span class="badge">{{ $event->is_demo ? 'JADWAL CONTOH' : ($event->event_at->isPast() ? 'ARSIP EVENT' : 'EVENT PBRC') }}</span><span class="photo-label">{{ strtoupper($event->name) }}<b>{{ $event->categories->pluck('name')->join(' / ') }}</b></span></a><div class="event-card-body"><div class="meta-line"><span>{{ $event->event_at->locale('id')->translatedFormat('d F Y') }}</span><span>{{ $event->city }}</span></div><h3>{{ $event->name }}</h3><div class="distance-tags">@foreach($event->categories as $category)<span>{{ $category->name }} · <b data-quota-event="{{ $event->slug }}" data-quota-category="{{ $category->name }}">{{ $category->slotsRemaining() }}</b> slot</span>@endforeach</div><div class="card-bottom"><div><small>{{ $event->registration_opens_at && $event->registration_opens_at->isFuture() ? 'Pendaftaran dibuka' : 'Lihat informasi' }}</small><strong>{{ $event->event_at->format('H.i') }} WIT</strong></div><a class="square-button" href="{{ route('events.show', $event->slug) }}" aria-label="Lihat {{ $event->name }}">↗</a></div></div></article>@endforeach</div>
    <div style="margin-top:28px">{{ $events->links() }}</div>@endif
</main>
@endsection
