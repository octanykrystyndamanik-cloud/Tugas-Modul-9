<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Lupa Kata Sandi - Klinik Sehat</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-klinik.png') }}">
    <link rel="stylesheet" href="{{ asset('css/clinic.css') }}">
    @include('partials.clarity')
</head>
<body class="login-body">
<div class="login-page">
    <section class="login-hero">
        <div class="brand login-brand">
            <img src="{{ asset('images/logo-klinik.png') }}" alt="Logo Klinik Sehat" style="width:44px;height:44px;object-fit:contain;flex-shrink:0;">
            <span>Klinik Sehat</span>
        </div>
        <h1>Rekam medis digital untuk<br>pelayanan yang lebih cepat<br>dan aman</h1>
        <ul>
            <li>Pendaftaran dan antrean terpusat</li>
            <li>Riwayat dan alergi pasien dalam satu layar</li>
            <li>E-resep langsung terkirim ke apotek</li>
        </ul>
        <p class="copyright">&copy; 2026 Klinik Sehat &middot; Data pasien dienkripsi dan hanya dapat diakses staf berwenang</p>
    </section>

    <section class="login-form-wrap">
        <div class="login-card">
            <h2>Lupa kata sandi?</h2>
            <p class="subtitle">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>

            @if(session('success'))
                <div class="alert success" role="status" data-clarity-mask="true">{{ session('success') }}</div>
                <div data-flash-toast data-flash-type="success" data-clarity-mask="true" hidden>{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert danger" role="alert" data-clarity-mask="true">{{ session('error') }}</div>
                <div data-flash-toast data-flash-type="error" data-clarity-mask="true" hidden>{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" data-validate="true" style="display:flex;flex-direction:column;gap:14px;">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@kliniksihat.id"
                        class="@error('email') is-invalid @enderror"
                        autocomplete="email"
                        required>
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <button class="btn primary full" type="submit" data-loading-text="Mengirim tautan...">Kirim tautan reset</button>
                <a href="{{ route('login') }}" class="btn outline full" style="text-align:center;">&larr; Kembali ke halaman masuk</a>
            </form>
        </div>
    </section>
</div>

<div id="toastContainer" class="toast-container" aria-live="polite"></div>
<script src="{{ asset('js/clinic-ux.js') }}" defer></script>
</body>
</html>
