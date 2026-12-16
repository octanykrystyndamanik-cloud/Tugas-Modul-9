(function () {
    'use strict';

    // 1. TOAST NOTIFICATION
    function showToast(message, type = 'success', duration = 4500) {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        const icons = { success: '✓', error: '⚠', warning: '!', info: 'i' };
        const toast = document.createElement('div');
        toast.className = `toast-item toast-${type}`;
        toast.innerHTML = `
            <strong aria-hidden="true">${icons[type] || '✓'}</strong>
            <span></span>
            <button type="button" class="toast-close" aria-label="Tutup notifikasi">&times;</button>
        `;
        toast.querySelector('span').textContent = message;

        const dismiss = () => {
            toast.classList.add('toast-hide');
            setTimeout(() => toast.remove(), 240);
        };

        toast.querySelector('.toast-close').addEventListener('click', dismiss);
        container.appendChild(toast);

        if (duration > 0) setTimeout(dismiss, duration);
    }

    // 2. LOADING SKELETON UNTUK TABEL
    function showTableSkeleton(container, rows = 5) {
        if (!container) return;
        let html = '<div class="skeleton-wrap" aria-busy="true" aria-label="Memuat data">';
        for (let i = 0; i < rows; i++) {
            html += `
                <div class="skeleton-row">
                    <div class="skeleton-box"></div>
                    <div class="skeleton-box"></div>
                    <div class="skeleton-box"></div>
                    <div class="skeleton-box"></div>
                    <div class="skeleton-box"></div>
                    <div class="skeleton-box tall"></div>
                </div>`;
        }
        html += '</div>';
        container.innerHTML = html;
    }

    // 3. ERROR STATE HELPER
    function showErrorState(container, message = 'Gagal memuat data. Periksa koneksi lalu coba lagi.', onRetry = null) {
        if (!container) return;
        container.innerHTML = `
            <div class="error-state" role="alert">
                <div class="error-state-icon" aria-hidden="true">⚠</div>
                <h3>Terjadi gangguan koneksi</h3>
                <p></p>
                <button type="button" class="btn outline js-retry-btn">↻ Coba Lagi</button>
            </div>
        `;
        container.querySelector('p').textContent = message;
        container.querySelector('.js-retry-btn').addEventListener('click', () => {
            if (typeof onRetry === 'function') onRetry();
            else window.location.reload();
        });
    }

    // 4. VALIDASI INLINE & SANITASI (.trim())
    function setFieldError(input, message) {
        const parent = input.closest('.field, .form-group') || input.parentElement;
        if (!parent) return;
        let errEl = parent.querySelector('.field-error[data-js-error]');
        if (!errEl && message) {
            errEl = document.createElement('span');
            errEl.className = 'field-error';
            errEl.setAttribute('data-js-error', '1');
            errEl.setAttribute('role', 'alert');
            parent.appendChild(errEl);
        }
        if (message) {
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            errEl.textContent = message;
        } else {
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
            if (errEl) errEl.remove();
        }
    }

    function validateField(input) {
        if (input.disabled || input.type === 'hidden') return true;
        const val = input.type === 'password' ? input.value : input.value.trim();

        if (input.type === 'checkbox' && input.hasAttribute('required') && !input.checked) {
            setFieldError(input, 'Centang persetujuan ini untuk melanjutkan.');
            return false;
        }
        if (input.hasAttribute('required') && !val) {
            setFieldError(input, 'Kolom ini wajib diisi.');
            return false;
        }
        if (val && input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            setFieldError(input, 'Format email belum benar, contoh: nama@kliniksehat.id');
            return false;
        }
        if (val && input.dataset.rule === 'nik' && !/^\d{16}$/.test(val)) {
            setFieldError(input, 'NIK wajib terdiri dari tepat 16 digit angka.');
            return false;
        }
        if (val && input.dataset.rule === 'phone' && !/^(\+62|0)8\d{8,12}$/.test(val)) {
            setFieldError(input, 'Gunakan nomor HP Indonesia yang valid (contoh: 081234567890).');
            return false;
        }
        if (val && input.type === 'number') {
            const num = Number(val);
            const min = input.getAttribute('min');
            const max = input.getAttribute('max');
            if (Number.isNaN(num) || (min !== null && num < Number(min)) || (max !== null && num > Number(max))) {
                setFieldError(input, `Nilai harus berupa angka antara ${min ?? 0} sampai ${max ?? 999}.`);
                return false;
            }
        }
        if (input.dataset.match) {
            const target = document.getElementById(input.dataset.match);
            if (target && input.value !== target.value) {
                setFieldError(input, 'Konfirmasi kata sandi tidak sama.');
                return false;
            }
        }

        setFieldError(input, '');
        return true;
    }

    // 5. INISIALISASI GLOBAL
    document.addEventListener('DOMContentLoaded', () => {
        // Trigger toast dari flash session Laravel
        document.querySelectorAll('[data-flash-toast]').forEach((el) => {
            showToast(el.textContent.trim(), el.dataset.flashType || 'success');
        });

        // Monitor koneksi offline/online (Error State)
        const offlineBanner = document.getElementById('globalOfflineBanner');
        const syncNetwork = () => {
            if (!offlineBanner) return;
            offlineBanner.hidden = navigator.onLine;
            if (!navigator.onLine) {
                showToast('Koneksi internet terputus. Periksa jaringan Anda.', 'error', 5000);
            }
        };
        window.addEventListener('offline', syncNetwork);
        window.addEventListener('online', () => {
            syncNetwork();
            showToast('Koneksi kembali tersambung.', 'success');
        });

        // Dropdown notifikasi & profil
        const closeDropdowns = () => {
            document.querySelectorAll('.topbar-dropdown').forEach((d) => (d.hidden = true));
        };
        document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const target = document.getElementById(btn.dataset.dropdownToggle);
                if (!target) return;
                const willOpen = target.hidden;
                closeDropdowns();
                target.hidden = !willOpen;
            });
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.topbar-menu-wrap')) closeDropdowns();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeDropdowns();
        });

        // Form handler: .trim(), validasi inline, skeleton GET, & tombol loading POST
        document.querySelectorAll('form').forEach((form) => {
            const isValidate = form.dataset.validate === 'true';

            if (isValidate) {
                form.setAttribute('novalidate', 'novalidate');
                form.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.addEventListener('blur', () => validateField(field));
                    field.addEventListener('input', () => {
                        if (field.classList.contains('is-invalid')) validateField(field);
                    });
                });
            }

            form.addEventListener('submit', (e) => {
                // Sanitasi spasi (.trim())
                form.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="search"], textarea').forEach((inp) => {
                    inp.value = inp.value.trim();
                });

                // Validasi inline
                if (isValidate) {
                    let firstBad = null;
                    form.querySelectorAll('input, select, textarea').forEach((field) => {
                        if (!validateField(field) && !firstBad) firstBad = field;
                    });
                    if (firstBad) {
                        e.preventDefault();
                        firstBad.focus();
                        showToast('Periksa kembali kolom yang masih kosong atau salah.', 'error');
                        return;
                    }
                }

                // Efek Loading Skeleton 400ms saat submit filter/cari GET
                if ((form.method || 'get').toLowerCase() === 'get' && form.dataset.skeletonTarget) {
                    const target = document.querySelector(form.dataset.skeletonTarget);
                    if (target) {
                        e.preventDefault();
                        showTableSkeleton(target, 5);
                        setTimeout(() => HTMLFormElement.prototype.submit.call(form), 400);
                    }
                    return;
                }

                // Kunci tombol & ubah teks jadi "Mengirim..." untuk form POST
                if ((form.method || 'get').toLowerCase() === 'post') {
                    const submitter = e.submitter || form.querySelector('button[type="submit"]');
                    if (submitter && submitter.name && submitter.value) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = submitter.name;
                        hidden.value = submitter.value;
                        form.appendChild(hidden);
                    }
                    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((btn) => {
                        btn.disabled = true;
                        btn.classList.add('is-loading');
                    });
                    if (submitter) {
                        const loadingText = submitter.dataset.loadingText || 'Mengirim...';
                        submitter.innerHTML = `<span class="btn-spinner" aria-hidden="true"></span> ${loadingText}`;
                    }
                }
            });
        });

        // Efek Loading Skeleton 400ms saat klik tab status / Reset / Segarkan
        document.querySelectorAll('[data-skeleton-click]').forEach((link) => {
            link.addEventListener('click', (e) => {
                const target = document.querySelector(link.dataset.skeletonClick);
                if (target && link.href) {
                    e.preventDefault();
                    showTableSkeleton(target, 5);
                    setTimeout(() => {
                        window.location.href = link.href;
                    }, 400);
                }
            });
        });
    });

    window.ClinicUX = { showToast, showTableSkeleton, showErrorState };
})();
