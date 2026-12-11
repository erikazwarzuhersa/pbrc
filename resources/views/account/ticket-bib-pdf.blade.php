<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #17201d; margin: 0; }
        .bib { border: 3px solid #17201d; height: 168mm; padding: 10mm; box-sizing: border-box; position: relative; }
        .top { font-size: 11px; letter-spacing: 2px; font-weight: bold; text-transform: uppercase; }
        h1 { margin: 5mm 0 2mm; font-size: 24px; }
        .event { font-size: 13px; color: #59635d; }
        .number { font-size: 96px; font-weight: bold; line-height: 1; letter-spacing: 4px; margin-top: 7mm; }
        .name { font-size: 22px; font-weight: bold; margin-top: 3mm; }
        .category { margin-top: 2mm; font-size: 13px; }
        .qr { position: absolute; right: 10mm; top: 34mm; width: 48mm; height: 48mm; }
        .qr img { width: 48mm; height: 48mm; }
        .qr-label { position: absolute; right: 10mm; top: 84mm; width: 48mm; text-align: center; font-size: 8px; letter-spacing: 1px; }
        .foot { position: absolute; left: 10mm; right: 10mm; bottom: 7mm; border-top: 1px solid #9aa39d; padding-top: 3mm; font-size: 9px; color: #59635d; }
    </style>
</head>
<body>
    <section class="bib">
        <div class="top">PBRC · Running Community · Nomor Peserta</div>
        <h1>{{ $ticket->event->name }}</h1>
        <div class="event">{{ $ticket->event->event_at->locale('id')->translatedFormat('d F Y H:i') }} WIT · {{ $ticket->event->city }}</div>
        <div class="number">{{ $ticket->bib_number }}</div>
        <div class="name">{{ $ticket->order->participant->full_name }}</div>
        <div class="category">Kategori {{ $ticket->category->name }}@if($ticket->order->participant->jersey_size) · Jersey {{ $ticket->order->participant->jersey_size }}@endif</div>
        <div class="qr"><img src="{{ $qrData }}" alt="QR tiket"></div>
        <div class="qr-label">QR TIKET · JANGAN DIBAGIKAN</div>
        <div class="foot">Cetak pada ukuran A5 lanskap. Pasang nomor dada dengan aman dan tunjukkan QR saat pemeriksaan race pack.</div>
    </section>
</body>
</html>
