@extends('layouts.app')
@section('title', 'E-tiket '.$ticket->bib_number.' — PBRC')
@section('content')
<main class="page">
    <span class="eyebrow">E-TIKET PBRC / {{ $ticket->order->order_code }}</span>
    <h1>{{ $ticket->event->name }}</h1>
    <div class="event-card" style="max-width:720px;padding:30px;margin-top:25px">
        <div class="eyebrow">BIB / NOMOR PESERTA</div>
        <div style="font-family:'Barlow Condensed';font-size:84px;font-weight:800">{{ $ticket->bib_number }}</div>
        <div class="info-row"><span>Nama</span><b>{{ $ticket->order->participant->full_name }}</b></div>
        <div class="info-row"><span>Kategori</span><b>{{ $ticket->category->name }}</b></div>
        <div class="info-row"><span>Event</span><b>{{ $ticket->event->event_at->locale('id')->translatedFormat('d F Y H:i') }} WIT · {{ $ticket->event->city }}</b></div>
        <div style="padding:20px 0;text-align:center">
            <div style="display:inline-block;background:#fff;padding:8px;line-height:0">{!! $qrSvg !!}</div>
            <div class="eyebrow" style="display:block;margin-top:8px">QR TIKET RAHASIA — JANGAN DIBAGIKAN</div>
        </div>
        <p class="demo-note">Tunjukkan e-tiket saat race pack collection. Bawa identitas yang sesuai.</p>
    </div>
    <a class="button lime" style="margin-top:20px" href="{{ route('account.ticket.pdf',$ticket) }}">Unduh PDF ↗</a>
    <a class="button" style="margin-top:20px" href="{{ route('account.ticket.bib',$ticket) }}">Unduh BIB untuk dicetak ↗</a>
</main>
@endsection
