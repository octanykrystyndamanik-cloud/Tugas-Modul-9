<script data-clarity-mask="true">
    (() => {
        const projectId = 'ztx0xpcxk2';
        const accepted = @json(session('clarity_consent', false));
        @unless(session('clarity_consent', false))
        const consentUrl = @json(route('clarity.consent'));
        const csrfToken = @json(csrf_token());
        @endunless

        function startClarity() {
            if (window.clarity) return;

            window.clarity = window.clarity || function () {
                (window.clarity.q = window.clarity.q || []).push(arguments);
            };
            window.clarity('consentv2', {
                ad_Storage: 'denied',
                analytics_Storage: 'granted'
            });

            const script = document.createElement('script');
            script.async = true;
            script.src = `https://www.clarity.ms/tag/${projectId}`;
            document.head.appendChild(script);
        }

        if (accepted) {
            startClarity();
            return;
        }

        const showNotice = () => {
            if (!document.body || document.getElementById('clarity-consent-notice')) return;

            const style = document.createElement('style');
            style.textContent = `
                .clarity-consent-backdrop{position:fixed;inset:0;z-index:2147483000;display:grid;place-items:end center;padding:20px;background:rgba(14,30,43,.48)}
                .clarity-consent-card{box-sizing:border-box;width:min(100%,640px);padding:22px 24px;border:1px solid #d6e1ea;border-radius:14px;background:#fff;color:#12283b;box-shadow:0 12px 40px rgba(0,0,0,.2);font:14px/1.55 Arial,sans-serif}
                .clarity-consent-card h2{margin:0 0 8px;font-size:18px}
                .clarity-consent-card p{margin:0 0 16px;color:#526b7c}
                .clarity-consent-card button{min-height:42px;padding:9px 18px;border:0;border-radius:8px;background:#0b5d97;color:#fff;font:600 14px Arial,sans-serif;cursor:pointer}
                .clarity-consent-card button:focus-visible{outline:3px solid #76b7e5;outline-offset:2px}
                @media(max-width:600px){.clarity-consent-backdrop{padding:12px}.clarity-consent-card{padding:18px}}
            `;
            document.head.appendChild(style);

            const backdrop = document.createElement('div');
            backdrop.id = 'clarity-consent-notice';
            backdrop.className = 'clarity-consent-backdrop';
            backdrop.innerHTML = `
                <section class="clarity-consent-card" role="dialog" aria-modal="true" aria-labelledby="clarity-consent-title">
                    <h2 id="clarity-consent-title">Pemberitahuan pengujian</h2>
                    <p>Aplikasi ini menggunakan Microsoft Clarity untuk merekam interaksi dan perjalanan pengguna selama pengujian Modul 9. Gunakan data dummy dan jangan masukkan informasi nyata atau rahasia. Rekaman baru dimulai setelah Anda memilih Baiklah. Persetujuan disimpan selama sesi aplikasi dan akan diminta kembali setelah sesi berakhir.</p>
                    <button type="button" id="clarity-consent-accept">Baiklah</button>
                </section>
            `;
            document.body.appendChild(backdrop);

            const button = document.getElementById('clarity-consent-accept');
            button.focus();
            button.addEventListener('click', () => {
                button.disabled = true;
                button.textContent = 'Menyimpan...';

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = consentUrl;

                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = csrfToken;
                form.appendChild(csrf);
                document.body.appendChild(form);
                form.submit();
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', showNotice, { once: true });
        } else {
            showNotice();
        }
    })();
</script>
