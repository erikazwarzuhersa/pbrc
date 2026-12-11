<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PBRC — Garis start. Cerita baru.')</title>
    <meta name="description" content="@yield('description', 'Event lari resmi PBRC. Temukan tantanganmu dan berlari bersama komunitas di Papua.')">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,700;1,800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pbrc.css') }}">
    <style>
        .status-pill{display:inline-block;border:1px solid var(--line);padding:5px 8px;font-size:10px;font-weight:700;letter-spacing:.5px}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 18px}.form-grid .full{grid-column:1/-1}
        .form-grid label{display:block;font-size:13px;margin:16px 0 0}.form-grid input,.form-grid select,.form-grid textarea{margin-top:7px}
        .check-list{display:grid;gap:12px;margin-top:18px;font-size:13px}.check-list label{display:flex;align-items:flex-start;gap:10px}.check-list input{width:auto;min-height:0;margin-top:3px}
        .data-table{width:100%;border-collapse:collapse;background:white}.data-table th,.data-table td{border-bottom:1px solid var(--line);padding:13px;text-align:left;font-size:13px;vertical-align:top}.data-table th{font-size:11px;letter-spacing:.6px}
        .alert-error{background:#fcebec;border-left:3px solid #ac2639;padding:14px;margin:16px 0;color:#762030;font-size:13px}.alert-success{background:#eef2e5;border-left:3px solid var(--lime);padding:14px;margin:16px 0;font-size:13px}
        .cookie-actions{display:flex;gap:8px;margin-top:12px}.hero-compact{min-height:420px}.hero-compact .hero-content{padding-top:55px}
        @media(max-width:600px){.form-grid{grid-template-columns:1fr}.form-grid .full{grid-column:auto}.data-table{display:block;overflow:auto}}
    </style>
</head>
<body>
<header class="site-header">
    <a class="brand" href="{{ route('home') }}">PBRC<span>RUNNING COMMUNITY</span></a>
    <nav aria-label="Navigasi utama">
        <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
        <a class="{{ request()->routeIs('events.*') ? 'active' : '' }}" href="{{ route('events.index') }}">Event lari</a>
        <a href="{{ route('information', 'tentang-kami') }}">Tentang PBRC</a>
        <a href="{{ route('information', 'faq') }}">FAQ</a>
        <a href="{{ route('information', 'kontak') }}">Kontak</a>
    </nav>
    <div class="header-actions">
        @auth
            @if(auth()->user()->role === 'rpc_staff')
                <a class="button small" href="{{ route('staff.dashboard') }}">Dashboard staf <span aria-hidden="true">↗</span></a>
            @else
                <a class="button small" href="{{ route('account.orders') }}">Akun saya <span aria-hidden="true">↗</span></a>
            @endif
        @else
            <a class="button small" href="{{ route('login') }}">Masuk <span aria-hidden="true">↗</span></a>
        @endauth
    </div>
</header>

@if (session('status'))<div class="page" style="min-height:0;padding-bottom:0"><div class="alert-success" role="status">{{ session('status') }}</div></div>@endif
@if ($errors->any())<div class="page" style="min-height:0;padding-bottom:0"><div class="alert-error" role="alert"><ul style="margin:0;padding-left:18px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

@yield('content')

<footer class="footer">
    <div><a class="brand" href="{{ route('home') }}">PBRC</a><p>Langkah bersama. Cerita tak terlupakan.</p><small>© {{ date('Y') }} PBRC. Kanal event milik PBRC.</small></div>
    <div><a href="{{ route('events.index') }}">Event lari</a><a href="{{ route('information', 'faq') }}">Pusat bantuan</a><a href="{{ route('information', 'kontak') }}">Hubungi PBRC</a></div>
    <div><a href="{{ route('information', 'syarat-ketentuan') }}">Syarat & ketentuan</a><a href="{{ route('information', 'kebijakan-privasi') }}">Kebijakan privasi</a></div>
    <div><a href="{{ url('/admin') }}">Portal Admin</a><a href="{{ route('staff.login') }}">Login Staf PBRC</a><small>Semua jadwal dalam WIT.</small></div>
</footer>
<aside class="cookie" id="cookie-banner" hidden aria-label="Pilihan cookie"><strong>Cookie, sesuai pilihanmu.</strong><p>Cookie penting menjalankan situs. Cookie opsional membantu statistik dan pemasaran.</p><div class="cookie-actions"><button type="button" id="cookie-reject">Tolak opsional</button><button type="button" id="cookie-accept">Terima semua</button></div></aside>
<script>
(() => { const banner=document.getElementById('cookie-banner'); if(!localStorage.getItem('pbrc-cookie-choice')) banner.hidden=false; document.getElementById('cookie-reject').onclick=()=>{localStorage.setItem('pbrc-cookie-choice','necessary');banner.hidden=true}; document.getElementById('cookie-accept').onclick=()=>{localStorage.setItem('pbrc-cookie-choice','all');banner.hidden=true}; })();
</script>
<script>
(() => {
    const markers = [...document.querySelectorAll('[data-quota-event][data-quota-category]')];
    const slugs = [...new Set(markers.map((marker) => marker.dataset.quotaEvent))];
    const refresh = async () => {
        await Promise.all(slugs.map(async (slug) => {
            try {
                const response = await fetch(`/api/event/${encodeURIComponent(slug)}/kuota`, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                for (const item of data.categories) {
                    for (const marker of markers.filter((entry) => entry.dataset.quotaEvent === slug && entry.dataset.quotaCategory === item.category)) {
                        marker.textContent = item.available;
                    }
                }
            } catch {}
        }));
    };
    if (markers.length) window.setInterval(refresh, 15000);
})();
</script>
</body>
</html>
