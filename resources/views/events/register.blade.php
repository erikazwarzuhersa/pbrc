@extends('layouts.app')
@section('title', 'Pendaftaran '.$event->name.' — PBRC')
@section('content')
<main class="page">
    <a class="text-link" href="{{ route('events.show', $event->slug) }}">← Kembali ke event</a>
    <div class="page-heading" style="margin-top:24px"><span class="eyebrow">PENDAFTARAN / {{ $event->name }}</span><h1>Data peserta.</h1><p>{{ $category->name }} · {{ $event->event_at->locale('id')->translatedFormat('d F Y') }} · {{ $event->city }}</p></div>
    @if(! $registrationOpen)
        <div class="notice">Pendaftaran belum dibuka atau sudah ditutup.</div>
    @elseif(! $phase)
        <div class="notice">Fase harga belum tersedia. Hubungi PBRC jika Anda memerlukan bantuan.</div>
    @else
        <div class="detail-layout">
            <section>
                @if($savedParticipant)<p class="notice">Data dari pendaftaran terakhir Anda sudah diisikan. Periksa dan perbarui jika ada yang berubah.</p>@endif
                <form method="POST" action="{{ route('registration.store', [$event->slug, $category->id]) }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="expected_phase_id" value="{{ $phase->id }}">
                    <input type="hidden" name="expected_total" value="{{ $phase->price + $phase->service_fee }}">
                    <h2>Identitas peserta</h2>
                    <div class="form-grid">
                        <label class="full">Nama sesuai identitas<input name="full_name" required maxlength="150" autocomplete="name" value="{{ old('full_name', $savedParticipant?->full_name ?? auth()->user()->name) }}"></label>
                        <label>Jenis identitas<select name="identity_type" required><option value="">Pilih</option>@foreach(['KTP', 'KIA', 'PASPOR'] as $type)<option value="{{ $type }}" @selected(old('identity_type', $savedParticipant?->identity_type) === $type)>{{ $type }}</option>@endforeach</select></label>
                        <label>Nomor identitas<input name="identity_number" required maxlength="32" autocomplete="off" value="{{ old('identity_number', $savedParticipant?->identity_number) }}"></label>
                        <label>Tanggal lahir<input type="date" name="birth_date" required value="{{ old('birth_date', $savedParticipant?->birth_date?->format('Y-m-d')) }}"></label>
                        <label>Jenis kelamin<select name="gender" required><option value="">Pilih</option>@foreach(['Laki-laki', 'Perempuan'] as $gender)<option value="{{ $gender }}" @selected(old('gender', $savedParticipant?->gender) === $gender)>{{ $gender }}</option>@endforeach</select></label>
                        <label>Nomor ponsel<input name="phone" type="tel" required maxlength="30" autocomplete="tel" value="{{ old('phone', $savedParticipant?->phone) }}"></label>
                        <label>Email peserta<input name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email', $savedParticipant?->email ?? auth()->user()->email) }}"></label>
                        <label>Kota domisili<input name="city" required maxlength="100" autocomplete="address-level2" value="{{ old('city', $savedParticipant?->city) }}"></label>
                        @if($event->jersey_available)
                            <label>Ukuran jersey<select name="jersey_size" required><option value="">Pilih ukuran</option>@foreach(['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $size)<option value="{{ $size }}" @selected(old('jersey_size', $savedParticipant?->jersey_size) === $size)>{{ $size }}</option>@endforeach</select>@if($event->jersey_info)<small>{{ $event->jersey_info }}</small>@endif</label>
                        @endif
                    </div>
                    <h2>Kontak darurat</h2>
                    <div class="form-grid">
                        <label>Nama kontak<input name="emergency_name" required maxlength="150" value="{{ old('emergency_name', $savedParticipant?->emergency_name) }}"></label>
                        <label>Hubungan<input name="emergency_relation" required maxlength="80" value="{{ old('emergency_relation', $savedParticipant?->emergency_relation) }}"></label>
                        <label class="full">Nomor ponsel kontak<input name="emergency_phone" type="tel" required maxlength="30" value="{{ old('emergency_phone', $savedParticipant?->emergency_phone) }}"></label>
                    </div>
                    <h2>Persetujuan</h2>
                    <div class="check-list">
                        <label><input type="checkbox" name="terms" value="1" required> Saya menyetujui syarat lomba dan kebijakan pembatalan yang berlaku.</label>
                        <label><input type="checkbox" name="privacy" value="1" required> Saya menyetujui pemrosesan data pribadi untuk pendaftaran dan penyelenggaraan lomba.</label>
                        <label><input type="checkbox" name="price_confirmed" value="1" required> Saya sudah meninjau dan menyetujui harga serta Biaya Layanan di bawah.</label>
                    </div>
                    <label style="display:flex;gap:10px;align-items:flex-start;margin-top:18px;font-size:13px"><input type="checkbox" name="guardian_consent" value="1" style="width:auto;min-height:0;margin-top:3px"> Peserta di bawah 18 tahun: orang tua/wali menyetujui pendaftaran ini.</label>
                    <label>Nama orang tua/wali<input name="guardian_name" maxlength="150" value="{{ old('guardian_name', $savedParticipant?->guardian_name) }}"></label>
                    <button class="button lime" style="margin-top:22px">Buat pesanan dan lanjut bayar ↗</button>
                </form>
            </section>
            <aside class="event-card" style="padding:24px;align-self:start">
                <span class="eyebrow">RINCIAN BIAYA</span><h2>{{ $category->name }}</h2>
                <div class="info-row"><span>Harga tiket ({{ $phase->phase === 'early_bird' ? 'Early Bird' : 'Normal' }})</span><b>Rp{{ number_format($phase->price, 0, ',', '.') }}</b></div>
                @if($phase->service_fee > 0)<div class="info-row"><span>Biaya Layanan</span><b>Rp{{ number_format($phase->service_fee, 0, ',', '.') }}</b></div>@endif
                <div class="info-row"><strong>Total bayar</strong><strong>Rp{{ number_format($phase->price + $phase->service_fee, 0, ',', '.') }}</strong></div>
                <p class="demo-note">Kuota ditahan selama 60 menit setelah pesanan dibuat. Biaya Layanan sama untuk semua metode pembayaran.</p>
            </aside>
        </div>
    @endif
</main>
@endsection
