<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Klinik Sehat' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-klinik.png') }}">
    <link rel="stylesheet" href="{{ asset('css/clinic.css') }}">

    @include('partials.clarity')

</head>
<body>
@php
    $role = session('user_role', 'resepsionis');
    $searchAction = $role === 'apoteker' ? route('rx.index') : route('patients.index');
    $searchPlaceholder = match ($role) {
        'apoteker' => 'Cari resep atau obat...',
        'dokter' => 'Cari pasien atau riwayat...',
        default => 'Cari pasien (nama / NIK / No. RM)...',
    };
@endphp

<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('images/logo-klinik.png') }}" alt="Logo Klinik Sehat" style="width:36px;height:36px;object-fit:contain;flex-shrink:0;">
            <span>Klinik Sehat</span>
        </a>
        <nav class="nav-menu" aria-label="Menu utama">
            <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span aria-hidden="true">&#9638;</span> Dashboard
            </a>

            @if(in_array($role, ['resepsionis', 'dokter', 'perawat']))
                <a class="nav-item {{ request()->routeIs('queue.*') ? 'active' : '' }}" href="{{ route('queue.index') }}">
                    <span aria-hidden="true">&#9783;</span> Antrean
                </a>
                <a class="nav-item {{ request()->routeIs('patients.*') ? 'active' : '' }}" href="{{ route('patients.index') }}">
                    <span aria-hidden="true">&#9786;</span> Data Pasien
                </a>
            @endif

            @if($role === 'perawat')
                <a class="nav-item {{ request()->routeIs('ttv.*') ? 'active' : '' }}" href="{{ route('ttv.index') }}">
                    <span aria-hidden="true">&#9829;</span> Input Tanda Vital
                </a>
            @endif

            @if(in_array($role, ['dokter', 'perawat']))
                <a class="nav-item {{ request()->routeIs('exam.*') ? 'active' : '' }}" href="{{ route('exam.index') }}">
                    <span aria-hidden="true">&#10010;</span> {{ $role === 'perawat' ? 'Anamnesis Awal' : 'Pemeriksaan' }}
                </a>
                <a class="nav-item {{ request()->routeIs('history.*') ? 'active' : '' }}" href="{{ route('history.index') }}">
                    <span aria-hidden="true">&#10226;</span> Riwayat Medis
                </a>
            @endif

            @if(in_array($role, ['apoteker', 'dokter']))
                <a class="nav-item {{ request()->routeIs('rx.*') ? 'active' : '' }}" href="{{ route('rx.index') }}">
                    <span aria-hidden="true">&#8478;</span> E-Resep
                </a>
            @endif

            @if($role === 'apoteker')
                <a class="nav-item {{ request()->routeIs('stock.*') ? 'active' : '' }}" href="{{ route('stock.index') }}">
                    <span aria-hidden="true">&#9636;</span> Stok Obat
                </a>
            @endif

            @if(in_array($role, ['resepsionis', 'apoteker']))
                <a class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                    <span aria-hidden="true">&#9637;</span> Laporan Harian
                </a>
            @endif

            <a class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                <span aria-hidden="true">&#9881;</span> Profil &amp; Pengaturan
            </a>
        </nav>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <form class="top-search" action="{{ $searchAction }}" method="GET" role="search">
                <span aria-hidden="true">&#8981;</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}" aria-label="{{ $searchPlaceholder }}">
            </form>

            <div class="top-actions">
                <div class="topbar-menu-wrap">
                    <button type="button" class="bell topbar-btn" data-dropdown-toggle="notifDropdown" aria-label="Notifikasi">
                        &#128276;<b>3</b>
                    </button>
                    <div id="notifDropdown" class="topbar-dropdown" data-clarity-mask="true" hidden>
                        <div class="topbar-dropdown-head">Notifikasi Klinik</div>
                        @if($role === 'dokter')
                            <a href="{{ route('exam.index') }}">Siti Nurhaliza siap diperiksa</a>
                            <a href="{{ route('rx.index') }}">Resep RX-0453 menunggu apoteker</a>
                            <a href="{{ route('history.index') }}">Alergi baru tercatat: Agus Setiawan</a>
                        @elseif($role === 'perawat')
                            <a href="{{ route('ttv.index') }}">3 pasien menunggu input TTV</a>
                            <a href="{{ route('queue.index') }}">Siti Nurhaliza siap ke dokter</a>
                            <a href="{{ route('queue.index') }}">Antrean A-007 belum check-in</a>
                        @elseif($role === 'apoteker')
                            <a href="{{ route('rx.index') }}">Resep baru RX-0454 — cek alergi</a>
                            <a href="{{ route('stock.index') }}">Stok Amoxicillin menipis</a>
                            <a href="{{ route('rx.index') }}">2 resep siap diserahkan</a>
                        @else
                            <a href="{{ route('patients.index') }}">Nama mirip terdeteksi — periksa NIK pasien</a>
                            <a href="{{ route('queue.index') }}">Cek daftar pasien belum check-in hari ini</a>
                            <a href="{{ route('dashboard') }}">Pra-registrasi online menunggu konfirmasi</a>
                        @endif
                    </div>
                </div>

                <div class="topbar-menu-wrap">
                    <button type="button" class="profile topbar-btn" data-clarity-mask="true" data-dropdown-toggle="profileDropdown">
                        <span class="avatar">{{ strtoupper(substr(session('user_name', 'SW'), 0, 2)) }}</span>
                        <span>{{ session('user_name', 'Sari Wulandari') }}</span>
                        <span aria-hidden="true">&#9662;</span>
                    </button>
                    <div id="profileDropdown" class="topbar-dropdown" data-clarity-mask="true" hidden>
                        <div class="topbar-dropdown-head">
                            {{ session('user_name', 'Sari Wulandari') }}
                            <div style="font-weight:400;font-size:11px;color:#617789;text-transform:capitalize;">
                                {{ $role }}
                            </div>
                        </div>
                        <a href="{{ route('settings.index') }}">Profil &amp; Pengaturan</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" data-loading-text="Keluar..." style="color:#b42318;font-weight:600;">
                                Keluar dari sistem
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="content">
            <div id="globalOfflineBanner" class="offline-banner" role="alert" hidden>
                <span><strong>Koneksi terputus.</strong> Gagal terhubung ke server, periksa jaringan Anda lalu coba muat ulang.</span>
                <button type="button" class="btn outline small" onclick="window.location.reload()">Coba Lagi</button>
            </div>

            @if(session('success'))
                <div data-flash-toast data-flash-type="success" data-clarity-mask="true" hidden>{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div data-flash-toast data-flash-type="error" data-clarity-mask="true" hidden>{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div data-flash-toast data-flash-type="error" data-clarity-mask="true" hidden>Periksa kembali input form yang masih salah.</div>
                <div class="alert danger" role="alert">
                    <strong>Periksa input:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<div id="toastContainer" class="toast-container" aria-live="polite"></div>
<script src="{{ asset('js/clinic-ux.js') }}" defer></script>
</body>
</html>
