@extends('layouts.app')

@section('content')
@php
    $currentUser = session('user_id') ? \App\Models\User::find(session('user_id')) : null;
    $displayName = $currentUser->name ?? session('user_name', 'Sari Wulandari');
    $displayRole = ucfirst($currentUser->role ?? session('user_role', 'resepsionis'));
    $displayEmail = $currentUser->email ?? 'resepsionis@kliniksihat.id';
    $displayPhone = $currentUser->nohp ?? '-';
    $initials = collect(explode(' ', trim($displayName)))
        ->filter()
        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Profil &amp; Pengaturan</div>
<div class="page-head">
    <div>
        <h1>Profil &amp; Pengaturan</h1>
        <p>Informasi akun dan preferensi sistem yang sedang digunakan.</p>
    </div>
</div>

<div class="two-column" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    <section class="panel" data-clarity-mask="true">
        <div class="profile-large">
            <span class="avatar large">{{ $initials ?: 'KS' }}</span>
            <div>
                <h2>{{ $displayName }}</h2>
                <p>{{ $displayRole }} &middot; Klinik Sehat</p>
            </div>
        </div>

        <div class="detail-grid" style="margin-bottom:22px;">
            <div><span>Email</span><b>{{ $displayEmail }}</b></div>
            <div><span>Peran</span><b>{{ $displayRole }}</b></div>
            <div><span>Nomor HP</span><b>{{ $displayPhone }}</b></div>
            <div><span>Status Akun</span><b>Aktif</b></div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn outline" type="submit" data-loading-text="Keluar..." style="color:#b42318;border-color:#b42318;">
                Keluar dari sistem
            </button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Preferensi Notifikasi</h2>
        </div>
        <p class="muted" style="margin-top:0;margin-bottom:16px;">Pengaturan ini tersimpan otomatis di perangkat Anda.</p>

        <div class="check-list" style="display:flex;flex-direction:column;">
            <label>
                <input type="checkbox" class="js-pref" data-key="pref_sound" checked>
                Suara panggilan antrean
            </label>
            <label>
                <input type="checkbox" class="js-pref" data-key="pref_rx" checked>
                Notifikasi e-resep masuk
            </label>
            <label>
                <input type="checkbox" class="js-pref" data-key="pref_allergy" checked>
                Peringatan alergi obat pasien
            </label>
        </div>
    </section>
</div>

<script data-clarity-mask="true">
document.querySelectorAll('.js-pref').forEach((cb) => {
    const saved = localStorage.getItem(cb.dataset.key);
    if (saved !== null) cb.checked = saved === '1';

    cb.addEventListener('change', () => {
        localStorage.setItem(cb.dataset.key, cb.checked ? '1' : '0');
        if (window.ClinicUX) {
            window.ClinicUX.showToast('Preferensi notifikasi berhasil disimpan.', 'success');
        }
    });
});
</script>
@endsection
