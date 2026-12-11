@extends('layouts.app')
@section('title', 'Permintaan data pribadi — PBRC')
@section('content')
<main class="page">
    <span class="eyebrow">AKUN PESERTA / DATA PRIBADI</span>
    <h1>Hak data pribadi.</h1>
    <nav class="account-nav">
        <a href="{{ route('account.orders') }}">Pesanan saya</a>
        <a href="{{ route('account.profile') }}">Profil</a>
        <a href="{{ route('account.data-requests') }}"><b>Permintaan data</b></a>
    </nav>
    <p>Ajukan akses, koreksi, atau penghapusan data. PBRC akan meninjau permintaan dan mencatat statusnya di sini.</p>
    <section class="event-card" style="padding:24px;max-width:760px">
        <form method="POST" action="{{ route('account.data-requests.store') }}">
            @csrf
            <label>Jenis permintaan
                <select name="request_type" required>
                    <option value="">Pilih jenis permintaan</option>
                    <option value="access">Akses salinan data saya</option>
                    <option value="correction">Koreksi data saya</option>
                    <option value="deletion">Penghapusan data saya</option>
                </select>
            </label>
            <label>Rincian<textarea name="details" required maxlength="2000" rows="5" placeholder="Jelaskan data atau koreksi yang diminta.">{{ old('details') }}</textarea></label>
            <button class="button lime" style="margin-top:18px">Kirim permintaan</button>
        </form>
    </section>
    <h2>Riwayat permintaan</h2>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>No.</th><th>Jenis</th><th>Dikirim</th><th>Status</th><th>Catatan PBRC</th></tr></thead><tbody>
    @forelse($dataRequests as $dataRequest)
        <tr><td>{{ $dataRequest->id }}</td><td>{{ ['access'=>'Akses','correction'=>'Koreksi','deletion'=>'Penghapusan'][$dataRequest->request_type] ?? $dataRequest->request_type }}</td><td>{{ $dataRequest->created_at->format('d M Y H:i') }} WIT</td><td>{{ ['submitted'=>'Dikirim','in_progress'=>'Diproses','resolved'=>'Selesai','rejected'=>'Tidak dapat dipenuhi'][$dataRequest->status] ?? $dataRequest->status }}</td><td>{{ $dataRequest->admin_response ?: 'Menunggu tinjauan' }}</td></tr>
    @empty
        <tr><td colspan="5">Belum ada permintaan data.</td></tr>
    @endforelse
    </tbody></table></div>
    {{ $dataRequests->links() }}
</main>
@endsection
