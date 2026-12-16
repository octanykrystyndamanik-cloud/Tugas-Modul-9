@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Dokter (Pemeriksaan &amp; E-Resep)</div>
        <h1>Workspace Dokter</h1>
        <p>Periksa pasien siap periksa, catat diagnosis ICD, kirim e-resep ke apotek, dan cek riwayat medis.</p>
    </div>
    <div class="head-buttons">
        <button type="button" class="btn outline" id="docRefreshBtn">&#8635; Segarkan</button>
    </div>
</div>

<div class="role-note">
    Peran <b>Dokter</b>: panggil/periksa pasien yang sudah memiliki TTV, perhatikan badge alergi obat, catat diagnosis &amp; resep, lalu selesaikan kunjungan.
</div>

<div class="stats-grid" style="margin-top:0;">
    <div class="stat-card">
        <span>Siap diperiksa</span>
        <strong id="docStatReady">2</strong>
        <small>TTV sudah lengkap</small>
    </div>
    <div class="stat-card">
        <span>Sedang diperiksa</span>
        <strong id="docStatExam">1</strong>
        <small>Dalam sesi konsultasi</small>
    </div>
    <div class="stat-card">
        <span>Selesai hari ini</span>
        <strong id="docStatDone">1</strong>
        <small>E-resep terkirim</small>
    </div>
    <div class="stat-card">
        <span>Total antrean dokter</span>
        <strong id="docStatTotal">4</strong>
        <small>Poli rawat jalan</small>
    </div>
</div>

<div class="two-column" style="grid-template-columns: minmax(0, 1.25fr) minmax(340px, 1fr);">
    <section class="panel">
        <div class="panel-head">
            <h2>Antrean Pemeriksaan Dokter</h2>
        </div>

        <div class="filter-bar" style="flex-wrap:wrap;">
            <input type="search" id="docSearch" placeholder="Cari nama pasien atau No. RM..." style="max-width:none;flex:1;min-width:180px;">
            <select id="docStatusFilter" style="width:175px;">
                <option value="Semua">Semua Status</option>
                <option value="Siap diperiksa">Siap diperiksa</option>
                <option value="Diperiksa">Diperiksa</option>
                <option value="Selesai">Selesai</option>
            </select>
            <button type="button" class="btn outline small" id="docResetBtn">Reset</button>
        </div>

        <div id="docQueueWrap" class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pasien</th>
                        <th>TTV</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
<tbody id="docQueueBody" data-clarity-mask="true"></tbody>
            </table>
        </div>

        <div style="margin-top:22px;padding-top:16px;border-top:1px solid #edf0f2;">
            <div class="panel-head" style="margin-bottom:10px;padding:0;">
                <h2>Riwayat Medis Singkat Pasien</h2>
            </div>
            <div id="docHistoryBox" class="role-note" style="margin:0;background:#f7fbfe;color:#12283b;">
                Pilih salah satu pasien di antrean untuk melihat ringkasan riwayat kunjungan dan peringatan alergi.
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Form Pemeriksaan &amp; E-Resep</h2>
        </div>

        <form id="docExamForm" data-validate="true" style="display:flex;flex-direction:column;gap:14px;">
            <div class="field">
                <label for="docPatientSelect">Pasien</label>
                <select id="docPatientSelect" name="visit_id" required>
                    <option value="">Pilih pasien antrean...</option>
                </select>
            </div>

            <div class="field">
                <label for="docComplaint">Keluhan Utama &amp; Anamnesis Dokter</label>
                <textarea id="docComplaint" name="anamnesis" rows="2" placeholder="Contoh: Demam dan batuk kering sejak 3 hari..." required></textarea>
            </div>

            <div class="form-grid" style="gap:12px;">
                <div class="field">
                    <label for="docIcd">Kode / Diagnosis ICD</label>
                    <input type="text" id="docIcd" name="diagnosis" placeholder="Contoh: J06.9 - ISPA Akut" required>
                </div>
                <div class="field">
                    <label for="docRx">Resep Obat &amp; Dosis</label>
                    <input type="text" id="docRx" name="prescription" placeholder="Contoh: Paracetamol 500mg 3x1" required>
                </div>
            </div>

            <div class="field">
                <label for="docAdvice">Edukasi &amp; Saran Medis</label>
                <input type="text" id="docAdvice" name="advice" placeholder="Contoh: Perbanyak minum air hangat dan istirahat">
            </div>

            <div class="form-actions" style="margin-top:6px;">
                <button type="submit" class="btn primary full" id="docSaveBtn" data-loading-text="Menyimpan &amp; Mengirim Resep...">
                    Simpan Pemeriksaan &amp; Kirim Resep
                </button>
            </div>
        </form>
    </section>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const initialVisits = [
        {
            id: 1, no: 'A-004', rm: 'RM-00104', name: 'Dimas Pratama', age: 19, gender: 'L',
            allergy: '', vitals: '118/76 · Nadi 76 · 36.6°C', complaint: 'Demam ringan & tenggorokan gatal 2 hari',
            status: 'Siap diperiksa', diagnosis: '', rx: '', history: 'Kunjungan terakhir (18 Nov 2026): Gastritis ringan — tidak ada alergi obat.'
        },
        {
            id: 2, no: 'A-005', rm: 'RM-00105', name: 'Nurul Hidayah', age: 41, gender: 'P',
            allergy: 'Ibuprofen', vitals: '132/84 · Nadi 84 · 37.8°C', complaint: 'Sakit kepala berdenyut sejak pagi',
            status: 'Diperiksa', diagnosis: 'G43.9 - Migrain', rx: 'Paracetamol 500mg 3x1', history: 'Riwayat alergi Ibuprofen (ruam kulit). Kontrol tekanan darah rutin.'
        },
        {
            id: 3, no: 'A-006', rm: 'RM-00106', name: 'Hendra Wijaya', age: 52, gender: 'L',
            allergy: 'Amoxicillin', vitals: '125/80 · Nadi 74 · 36.5°C', complaint: 'Batuk berdahak 4 hari',
            status: 'Siap diperiksa', diagnosis: '', rx: '', history: 'Alergi Amoxicillin. Rutin cek kolesterol tiap 3 bulan.'
        },
        {
            id: 4, no: 'A-007', rm: 'RM-00107', name: 'Maya Sari', age: 27, gender: 'P',
            allergy: '', vitals: '115/74 · Nadi 72 · 36.5°C', complaint: 'Nyeri ulu hati setelah makan pedas',
            status: 'Selesai', diagnosis: 'K29.7 - Gastritis', rx: 'Antasida Doen 3x1', history: 'Selesai diperiksa hari ini · E-resep sudah dikirim ke Farmasi.'
        }
    ];

    let visits = [...initialVisits];
    const bodyEl = document.getElementById('docQueueBody');
    const wrapEl = document.getElementById('docQueueWrap');
    const selectEl = document.getElementById('docPatientSelect');
    const searchEl = document.getElementById('docSearch');
    const filterEl = document.getElementById('docStatusFilter');
    const historyBox = document.getElementById('docHistoryBox');

    function updateStats() {
        document.getElementById('docStatReady').textContent = visits.filter(v => v.status === 'Siap diperiksa').length;
        document.getElementById('docStatExam').textContent = visits.filter(v => v.status === 'Diperiksa').length;
        document.getElementById('docStatDone').textContent = visits.filter(v => v.status === 'Selesai').length;
        document.getElementById('docStatTotal').textContent = visits.length;
    }

    function syncSelect(selectedId = null) {
        const current = selectedId ?? selectEl.value;
        selectEl.innerHTML = '<option value="">Pilih pasien antrean...</option>' + visits.map(v =>
            `<option value="${v.id}">${v.no} — ${v.name} (${v.rm}) [${v.status}]</option>`
        ).join('');
        if (current) selectEl.value = String(current);
    }

    window.examineVisit = function (id) {
        const v = visits.find(x => x.id === id);
        if (!v) return;
        if (v.status === 'Siap diperiksa') v.status = 'Diperiksa';

        syncSelect(id);
        document.getElementById('docComplaint').value = v.complaint || '';
        document.getElementById('docIcd').value = v.diagnosis || '';
        document.getElementById('docRx').value = v.rx || '';

        const allergyWarn = v.allergy
            ? `<div class="warning-box" style="margin:0 0 8px;">&#9888; <b>Alergi Obat: ${v.allergy}</b> — hindari resep golongan terkait.</div>`
            : `<div style="margin-bottom:6px;color:#166a55;font-weight:600;">&#10003; Tidak ada riwayat alergi obat tercatat.</div>`;

        historyBox.innerHTML = `
            ${allergyWarn}
            <div><b>${v.name}</b> (${v.rm} &middot; ${v.age} th) &mdash; TTV: ${v.vitals}</div>
            <div style="margin-top:4px;color:#526b7c;">${v.history}</div>
        `;

        updateStats();
        renderTable();
        document.getElementById('docIcd').focus();
    };

    function statusBadgeClass(st) {
        if (st === 'Selesai') return 'status-selesai';
        if (st === 'Diperiksa') return 'status-diperiksa';
        return 'status-siap-diperiksa';
    }

    function renderTable() {
        const q = searchEl.value.trim().toLowerCase();
        const st = filterEl.value;
        const filtered = visits.filter(v => {
            const matchQ = !q || v.name.toLowerCase().includes(q) || v.rm.toLowerCase().includes(q) || v.no.toLowerCase().includes(q);
            const matchS = st === 'Semua' || v.status === st;
            return matchQ && matchS;
        });

        if (filtered.length === 0) {
            bodyEl.innerHTML = `
                <tr><td colspan="5">
                    <div class="empty-state" style="padding:24px 12px;">
                        <div class="empty-state-icon">&#128269;</div>
                        <h3>Pasien tidak ditemukan</h3>
                        <p>Tidak ada pasien yang cocok dengan filter pemeriksaan saat ini.</p>
                        <button type="button" class="btn outline small" id="docEmptyReset">Reset Filter</button>
                    </div>
                </td></tr>`;
            document.getElementById('docEmptyReset')?.addEventListener('click', () => {
                searchEl.value = '';
                filterEl.value = 'Semua';
                renderTable();
            });
            return;
        }

        bodyEl.innerHTML = filtered.map(v => {
            const allergyHtml = v.allergy ? `<em class="allergy">&#9888; ${v.allergy}</em>` : '';
            const actionLabel = v.status === 'Selesai' ? 'Lihat/Edit' : (v.status === 'Diperiksa' ? 'Lanjut' : 'Periksa');
            return `
                <tr>
                    <td><b>${v.no}</b></td>
                    <td><b>${v.name}</b> ${allergyHtml}<small>${v.rm} &middot; ${v.age} th</small></td>
                    <td><small style="margin:0;">${v.vitals}</small></td>
                    <td><span class="status ${statusBadgeClass(v.status)}">${v.status}</span></td>
                    <td>
                        <button type="button" class="btn primary small" onclick="examineVisit(${v.id})">${actionLabel}</button>
                    </td>
                </tr>`;
        }).join('');
    }

    function refreshWithSkeleton() {
        if (!window.ClinicUX) return renderTable();
        window.ClinicUX.showTableSkeleton(wrapEl, 4);
        setTimeout(() => {
            wrapEl.innerHTML = `
                <table>
                    <thead><tr><th>No.</th><th>Pasien</th><th>TTV</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="docQueueBody"></tbody>
                </table>`;
            renderTable();
        }, 350);
    }

    searchEl.addEventListener('input', renderTable);
    filterEl.addEventListener('change', renderTable);
    document.getElementById('docResetBtn').addEventListener('click', () => {
        searchEl.value = '';
        filterEl.value = 'Semua';
        refreshWithSkeleton();
    });
    document.getElementById('docRefreshBtn').addEventListener('click', refreshWithSkeleton);

    const form = document.getElementById('docExamForm');
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const id = Number(selectEl.value);
        const v = visits.find(x => x.id === id);
        if (!v) return;

        const btn = document.getElementById('docSaveBtn');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.classList.add('is-loading');
        btn.innerHTML = '<span class="btn-spinner"></span> Menyimpan &amp; Mengirim Resep...';

        setTimeout(() => {
            v.complaint = document.getElementById('docComplaint').value.trim();
            v.diagnosis = document.getElementById('docIcd').value.trim();
            v.rx = document.getElementById('docRx').value.trim();
            v.status = 'Selesai';
            v.history = `Pemeriksaan selesai: ${v.diagnosis} · Resep: ${v.rx}.`;

            btn.disabled = false;
            btn.classList.remove('is-loading');
            btn.innerHTML = origHtml;

            updateStats();
            syncSelect(id);
            renderTable();
            form.reset();

            if (window.ClinicUX) {
                window.ClinicUX.showToast('Pemeriksaan selesai dan e-resep dikirim ke Apoteker.', 'success');
            }
        }, 400);
    });

    updateStats();
    syncSelect();
    renderTable();
});
</script>
@endsection
