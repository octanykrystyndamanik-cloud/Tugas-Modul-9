<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Masuk - Klinik Sehat</title>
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
            <h2>Masuk ke sistem</h2>
            <p class="subtitle">Gunakan akun yang terdaftar di klinik Anda.</p>

            @if(session('msg') || session('success'))
                <div class="alert success" role="status" data-clarity-mask="true">{{ session('msg') ?? session('success') }}</div>
                <div data-flash-toast data-flash-type="success" data-clarity-mask="true" hidden>{{ session('msg') ?? session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert danger" role="alert" data-clarity-mask="true">{{ session('error') }}</div>
                <div data-flash-toast data-flash-type="error" data-clarity-mask="true" hidden>{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('login.process') }}" data-validate="true" style="display:flex;flex-direction:column;gap:14px;">
                @csrf

                <div class="field">
                    <label>Masuk sebagai</label>
                    <div class="role-grid">
                        @foreach ([
                            'resepsionis' => 'Resepsionis',
                            'dokter' => 'Dokter',
                            'perawat' => 'Perawat',
                            'apoteker' => 'Apoteker'
                        ] as $value => $label)
                            <label class="role-option">
                                <input type="radio"
                                    name="role"
                                    value="{{ $value }}"
                                    {{ old('role', 'resepsionis') === $value ? 'checked' : '' }}>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@kliniksihat.id"
                        class="@error('email') is-invalid @enderror"
                        autocomplete="username"
                        required>
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-wrap" data-clarity-mask="true">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Masukkan kata sandi"
                            class="@error('password') is-invalid @enderror"
                            autocomplete="current-password"
                            required>
                        <button type="button" onclick="togglePassword(this)">Tampilkan</button>
                    </div>
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="login-options" style="margin:2px 0 4px;">
                    <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
                    <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>

                <button class="btn primary full" type="submit" data-loading-text="Memproses masuk...">Masuk</button>

                <div class="demo-box" data-clarity-mask="true" style="line-height:1.6;">
                    <b>Akun demo (password: Sehat2026):</b><br>
                    resepsionis@kliniksihat.id &middot; dokter@kliniksihat.id<br>
                    perawat@kliniksihat.id &middot; apoteker@kliniksihat.id
                </div>
            </form>

            <p class="register-text" style="margin-top:18px;">
                Belum punya akun? <a href="{{ route('register') }}">Ajukan akun staf</a>
            </p>
        </div>
    </section>
</div>

<div id="toastContainer" class="toast-container" aria-live="polite"></div>
<script src="{{ asset('js/clinic-ux.js') }}" defer></script>
<script data-clarity-mask="true">
function togglePassword(btn) {
    const x = document.getElementById('password');
    const show = x.type === 'password';
    x.type = show ? 'text' : 'password';
    btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
}
</script>
</body>
</html>
