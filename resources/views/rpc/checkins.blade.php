@extends('layouts.app')
@section('title', 'Peserta check-in · '.$event->name)
@section('content')
<main class="page">
    <a class="text-link" href="{{ route('staff.dashboard') }}">← Dashboard staf</a>
    <span class="eyebrow" style="display:block;margin-top:22px">DAFTAR CHECK-IN / {{ $event->name }}</span>
    <h1>Peserta yang sudah hadir.</h1>
    <p class="muted">{{ $checkins->total() }} pengambilan race pack tercatat untuk event ini.</p>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>BIB</th><th>Nama peserta</th><th>Kategori</th><th>Waktu check-in (WIT)</th><th>Petugas</th></tr></thead><tbody>
        @forelse($checkins as $checkin)
            <tr><td><b>{{ $checkin->ticket->bib_number }}</b></td><td>{{ $checkin->ticket->order->participant->full_name }}</td><td>{{ $checkin->ticket->category->name }}</td><td>{{ $checkin->claimed_at->timezone('Asia/Jayapura')->format('d M Y H:i') }}</td><td>{{ $checkin->staff->name }}</td></tr>
        @empty
            <tr><td colspan="5">Belum ada peserta yang check-in.</td></tr>
        @endforelse
    </tbody></table></div>
    {{ $checkins->links() }}
</main>
@endsection
