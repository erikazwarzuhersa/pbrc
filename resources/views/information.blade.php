@extends('layouts.app')
@php
    $titles = [
        'tentang-kami' => 'Tentang PBRC.',
        'faq' => 'Pertanyaan? Kita bantu.',
        'kontak' => 'Tetap terhubung.',
        'syarat-ketentuan' => 'Syarat & ketentuan.',
        'kebijakan-privasi' => 'Kebijakan privasi.',
    ];
@endphp
@section('title', $titles[$page].' — PBRC')
@section('content')
<main class="page">
    <div class="page-heading"><span class="eyebrow">PUSAT INFORMASI / PBRC</span><h1>{{ $titles[$page] }}</h1></div>
    <div class="content-text">
        @if($page === 'tentang-kami')
            <p>PBRC Running Community menghubungkan pelari dan penyelenggara event melalui kegiatan lari yang tertata, aman, dan terbuka bagi komunitas di Papua.</p>
            <h2>Yang kami kerjakan</h2>
            <p>Kami membantu peserta menemukan event, mendaftar, menyimpan e-tiket, dan memperoleh informasi penting sebelum hari lomba. Setiap event memiliki informasi, kategori, perlengkapan, dan jadwalnya sendiri.</p>
            <h2>Untuk komunitas</h2>
            <p>PBRC bekerja bersama komunitas lokal, relawan, mitra, dan sponsor untuk menghadirkan pengalaman lari yang bermanfaat bagi peserta serta daerah penyelenggara.</p>
            <p>Informasi penyelenggara dan kontak resmi dapat dilihat pada halaman <a href="{{ route('information', 'kontak') }}">Kontak</a>.</p>
        @elseif($page === 'faq')
            @foreach([
                ['Bagaimana cara mendaftar event PBRC?', 'Pilih event dan kategori, buat akun, lalu verifikasi email. Isi data peserta dan tinjau rincian biaya sebelum membayar.'],
                ['Metode pembayaran apa yang tersedia?', 'Pembayaran melalui Midtrans Snap: QRIS, virtual account, dan e-wallet, sesuai metode yang tersedia saat checkout.'],
                ['Berapa lama batas pembayaran?', 'Pesanan menahan kuota selama 60 menit. Pembayaran yang terlambat diperiksa dan ditangani sesuai ketersediaan kuota.'],
                ['Apakah tiket bisa dibatalkan atau dipindahtangankan?', 'Tiket tidak dapat dipindahtangankan atau diubah kategori. Kebijakan pembatalan ditampilkan sebelum pembayaran.'],
                ['Bolehkah race pack diambil oleh wakil?', 'Ya, wakil membawa surat kuasa dan identitas yang disyaratkan. Nama wakil dicatat saat pengambilan.'],
                ['Zona waktu apa yang digunakan?', 'Jadwal ditampilkan sebagai WIT (Asia/Jayapura, UTC+9).'],
            ] as [$question, $answer])
                <details class="faq-item"><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
            @endforeach
        @elseif($page === 'kontak')
            <p>Butuh bantuan akun atau informasi event? Hubungi tim PBRC melalui kanal bantuan resmi.</p>
            <p>Untuk permintaan akses, koreksi, atau penghapusan data pribadi, sertakan alamat email akun. Jangan kirim kata sandi atau nomor identitas.</p>
        @elseif($page === 'kebijakan-privasi')
            <div class="notice">Dokumen ini harus ditinjau dan disahkan PBRC sebelum penjualan dibuka.</div>
            <h2>Data dan penggunaannya</h2><p>PBRC mengumpulkan data akun dan peserta yang diperlukan untuk pendaftaran, pembayaran, tiket, keselamatan, dan pengambilan race pack. Nomor identitas dan kontak darurat dienkripsi saat disimpan.</p>
            <h2>Hak peserta</h2><p>Peserta dapat mengajukan akses, koreksi, atau penghapusan data melalui kanal kontak PBRC. Data identitas dan kontak darurat dijadwalkan untuk dianonimkan 90 hari setelah event.</p>
            <h2>Perlindungan data</h2><p>Akses dibatasi berdasarkan peran dan dicatat pada audit. Insiden data ditangani sesuai ketentuan yang berlaku.</p>
        @else
            <div class="notice">Dokumen awal untuk pratinjau. PBRC dan konsultan hukum perlu meninjau ketentuan ini sebelum penjualan.</div>
            <h2>Akun dan pendaftaran</h2><p>Registrasi publik selalu membuat akun Peserta. Satu pesanan berlaku untuk satu tiket dan satu peserta. Email harus terverifikasi sebelum checkout.</p>
            <h2>Harga dan pembayaran</h2><p>Harga tiket dan Biaya Layanan ditampilkan terpisah sebelum pembayaran. Biaya Layanan sama untuk semua metode bayar. Tiket tidak dapat dipindahtangankan atau diubah kategori.</p>
            <h2>Keselamatan dan race pack</h2><p>Peserta mengikuti ketentuan usia kategori, petunjuk keselamatan, dan jadwal resmi. Pengambilan race pack oleh wakil memerlukan surat kuasa.</p>
        @endif
    </div>
</main>
@endsection
