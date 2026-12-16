<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.clarity')
    <title>Daftar - Klinik Sehat</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-klinik.png') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Inter, Arial, Helvetica, sans-serif; }
        body { min-height: 100vh; background: #fff; display: flex; align-items: center; justify-content: center; }
        .register-page { width: 100%; min-height: 100vh; display: flex; background: white; }

        .register-hero {
            width: 40%; background: #07547d; color: white; padding: 40px 64px;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .brand { display: flex; align-items: center; gap: 14px; font-size: 18px; font-weight: bold; }
        .hero-content { margin-top: 28px; }
        .hero-content h1 { font-size: 23px; line-height: 1.35; max-width: 360px; margin-bottom: 28px; }
        .hero-list { list-style: none; }
        .hero-list li { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; font-size: 13px; color: #e8f3f8; }
        .check-icon {
            width: 19px; height: 19px; border-radius: 50%; background: rgba(255,255,255,0.18);
            display: flex; align-items: center; justify-content: center; font-size: 11px; flex: none;
        }
        .copyright { font-size: 11px; color: #d7e8ef; }

        .register-form-wrapper {
            width: 60%; background: #fff; display: flex; justify-content: center;
            padding: 45px 40px; overflow-y: auto;
        }
        .register-card { width: 100%; max-width: 450px; }
        .register-card h2 { font-size: 28px; color: #1f2933; margin-bottom: 7px; }
        .subtitle { color: #617789; font-size: 14px; line-height: 1.5; margin-bottom: 24px; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: bold; color: #183248; margin-bottom: 7px; }
        .form-control {
            width: 100%; height: 42px; border: 1px solid #b8c9d5; border-radius: 7px;
            padding: 0 13px; font-size: 13px; outline: none; background: white; color: #12283b;
        }
        .form-control:focus { border-color: #0877aa; box-shadow: 0 0 0 2px rgba(8,119,170,0.14); }
        .form-control.is-invalid { border-color: #b42318 !important; background: #fff9f9; }
        .field-error { color: #b42318; font-size: 11.5px; font-weight: 500; margin-top: 5px; display: block; }
        select.form-control { cursor: pointer; }

        .password-wrapper { position: relative; }
        .password-wrapper .form-control { padding-right: 82px; }
        .show-password {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            border: none; background: transparent; color: #0c679d; font-size: 12px; font-weight: bold; cursor: pointer;
        }

        .password-strength { display: flex; gap: 5px; margin-top: 8px; margin-bottom: 8px; }
        .strength-bar { height: 5px; flex: 1; background: #e5ecf1; border-radius: 5px; transition: background 0.2s; }
        .strength-bar.active { background: #0b7a6b; }
        .password-rules { list-style: none; font-size: 12px; color: #5d7284; line-height: 1.7; }
        .password-rules li::before { content: "○ "; }
        .password-rules li.ok { color: #0b7a6b; font-weight: 600; }
        .password-rules li.ok::before { content: "✓ "; }

        .agreement { display: flex; flex-direction: column; margin-top: 6px; margin-bottom: 22px; }
        .agreement-row { display: flex; align-items: flex-start; gap: 8px; }
        .agreement input { width: 16px; height: 16px; margin-top: 2px; cursor: pointer; flex: none; }
        .agreement label { font-size: 12.5px; color: #3f5465; line-height: 1.5; cursor: pointer; font-weight: 400; margin: 0; }

        .btn-register {
            width: 100%; height: 42px; border: none; border-radius: 7px; background: #0c679d; color: white;
            font-size: 14px; font-weight: bold; cursor: pointer; transition: 0.2s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-register:hover { background: #075a84; }
        .btn-register.is-loading { opacity: 0.78; cursor: not-allowed; pointer-events: none; }
        .btn-spinner {
            width: 14px; height: 14px; border: 2px solid currentColor; border-right-color: transparent;
            border-radius: 50%; display: inline-block; animation: spinBtn 0.65s linear infinite;
        }
        @keyframes spinBtn { to { transform: rotate(360deg); } }

        .login-text { text-align: center; margin-top: 22px; font-size: 13px; color: #617789; }
        .login-text a { color: #0c679d; text-decoration: underline; font-weight: 600; }

        .alert-danger {
            background: #fee5e2; color: #9d2e27; border: 1px solid #f6c6c1;
            border-radius: 7px; padding: 10px 12px; margin-bottom: 18px; font-size: 13px;
        }

        /* Toast */
        .toast-container {
            position: fixed; right: 24px; bottom: 24px; z-index: 9999;
            display: flex; flex-direction: column; gap: 10px; max-width: 380px; width: calc(100% - 32px); pointer-events: none;
        }
        .toast-item {
            pointer-events: auto; display: flex; align-items: flex-start; gap: 10px;
            padding: 13px 16px; border-radius: 10px; background: #12283b; color: #fff; font-size: 13px;
            box-shadow: 0 10px 28px rgba(12, 40, 62, 0.28); border-left: 4px solid #16a34a;
        }
        .toast-item.toast-error { border-left-color: #dc2626; background: #450a0a; }
        .toast-close { margin-left: auto; background: none; border: 0; color: #fff; cursor: pointer; font-size: 16px; }

        @media (max-width: 900px) {
            .register-page { flex-direction: column; }
            .register-hero { width: 100%; min-height: auto; padding: 28px 24px; gap: 20px; }
            .register-form-wrapper { width: 100%; padding: 32px 24px; }
        }
    </style>
</head>
<body>
<div class="register-page">
    <section class="register-hero">
        <div>
            <div class="brand">
                <img src="{{ asset('images/logo-klinik.png') }}" alt="Logo Klinik Sehat" style="width:44px;height:44px;object-fit:contain;flex-shrink:0;">
                <span>Klinik Sehat</span>
            </div>
            <div class="hero-content">
                <h1>Rekam medis digital untuk pelayanan yang lebih cepat dan aman</h1>
                <ul class="hero-list">
                    <li><span class="check-icon">&#10003;</span><span>Pendaftaran dan antrean terpusat</span></li>
                    <li><span class="check-icon">&#10003;</span><span>Riwayat dan alergi pasien dalam satu layar</span></li>
                    <li><span class="check-icon">&#10003;</span><span>E-resep langsung terkirim ke apotek</span></li>
                </ul>
            </div>
        </div>
        <p class="copyright">&copy; 2026 Klinik Sehat &middot; Data pasien dienkripsi dan hanya dapat diakses staf berwenang</p>
    </section>

    <section class="register-form-wrapper">
        <div class="register-card">
            <h2>Ajukan akun staf</h2>
            <p class="subtitle">Lengkapi data diri Anda untuk mendaftarkan akun staf klinik.</p>

            @if(session('error'))
                <div class="alert-danger" role="alert" data-clarity-mask="true">{{ session('error') }}</div>
                <div data-flash-toast data-flash-type="error" data-clarity-mask="true" hidden>{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert-danger" role="alert">
                    <ul style="margin-left:16px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ url('/register') }}" method="POST" data-validate="true">
                @csrf

                <div class="form-group">
                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="form-control" placeholder="Sesuai identitas, mis. Andika Pratama" autocomplete="name" required>
                </div>

                <div class="form-group">
                    <label for="role">Peran</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="" disabled {{ old('role') ? '' : 'selected' }}>Pilih peran</option>
                        <option value="resepsionis" {{ old('role') === 'resepsionis' ? 'selected' : '' }}>Resepsionis</option>
                        <option value="dokter" {{ old('role') === 'dokter' ? 'selected' : '' }}>Dokter</option>
                        <option value="perawat" {{ old('role') === 'perawat' ? 'selected' : '' }}>Perawat</option>
                        <option value="apoteker" {{ old('role') === 'apoteker' ? 'selected' : '' }}>Apoteker</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@kliniksihat.id" autocomplete="email" required>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP</label>
                    <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" class="form-control" placeholder="081234567890" data-rule="phone" autocomplete="tel" required>
                </div>

                <div class="form-group">
                    <label for="password">Kata sandi</label>
                    <div class="password-wrapper" data-clarity-mask="true">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                        <button type="button" class="show-password" onclick="togglePassword('password', this)">Tampilkan</button>
                    </div>
                    <div class="password-strength" id="pwMeter" data-clarity-mask="true">
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                    </div>
                    <ul class="password-rules" id="pwRules" data-clarity-mask="true">
                        <li data-r="len">Minimal 8 karakter</li>
                        <li data-r="up">Ada huruf besar</li>
                        <li data-r="num">Ada angka</li>
                    </ul>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Ulangi kata sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ketik ulang kata sandi" data-match="password" autocomplete="new-password" data-clarity-mask="true" required>
                </div>

                <div class="form-group agreement">
                    <div class="agreement-row">
                        <input type="checkbox" id="agreement" name="agreement" required>
                        <label for="agreement">Saya menyetujui kebijakan privasi dan menjaga kerahasiaan data pasien.</label>
                    </div>
                </div>

                <button type="submit" class="btn-register" data-loading-text="Mendaftar...">Daftar Akun</button>
            </form>

            <div class="login-text">
                Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
    </section>
</div>

<div id="toastContainer" class="toast-container" aria-live="polite"></div>
<script src="{{ asset('js/clinic-ux.js') }}" defer></script>
<script data-clarity-mask="true">
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
}

document.getElementById('password').addEventListener('input', function (e) {
    const val = e.target.value;
    const checks = { len: val.length >= 8, up: /[A-Z]/.test(val), num: /\d/.test(val) };
    document.querySelectorAll('#pwRules li').forEach((li) => {
        li.classList.toggle('ok', checks[li.dataset.r]);
    });
    const score = Object.values(checks).filter(Boolean).length + (val.length >= 12 ? 1 : 0);
    document.querySelectorAll('#pwMeter .strength-bar').forEach((bar, i) => {
        bar.classList.toggle('active', i < score);
    });
});
</script>
</body>
</html>
