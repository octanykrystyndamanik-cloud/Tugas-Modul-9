@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Perawat (TTV &amp; Anamnesis)</div>
        <h1>Workspace Perawat</h1>
        <p>Catat tanda vital (TTV), alergi, dan keluhan awal sebelum pasien diperiksa dokter.</p>
    </div>
    <div class="head-buttons">
        <button type="button" class="btn outline" id="nurseRefreshBtn">&#8635; Segarkan</button>
    </div>
</div>

<div class="role-note">
    Peran <b>Perawat</b>: input TTV (tekanan darah, nadi, suhu, SpO2, BB/TB), verifikasi alergi, dan ubah status menjadi <b>Siap diperiksa</b>.
</div>

<div class="stats-grid" style="margin-top:0;">
    <div class="stat-card">
        <span>Menunggu TTV</span>
        <strong id="nurseStatWaiting">3</strong>
        <small>Perlu pengukuran tanda vital</small>
    </div>
    <div class="stat-card">
        <span>Siap diperiksa</span>
        <strong id="nurseStatReady">1</strong>
        <small>Sudah lengkap TTV</small>
    </div>
    <div class="stat-card">
        <span>Alergi terdeteksi</span>
        <strong>2</strong>
        <small>Perlu perhatian dokter</small>
    </div>
    <div class="stat-card">
        <span>Total antrean poli</span>
        <strong id="nurseStatTotal">4</strong>
        <small>Hari ini</small>
    </div>
</div>

<div class="two-column" style="grid-template-columns: minmax(0, 1.35fr) minmax(320px, 1fr);">
    <section class="panel">
        <div class="panel-head">
            <h2>Antrean Tanda Vital</h2>
        </div>

        <div class="filter-bar" style="flex-wrap:wrap;">
            <input type="search" id="nurseSearch" placeholder="Cari nama pasien atau No. RM..." style="max-width:none;flex:1;min-width:180px;">
            <select id="nurseStatusFilter" style="width:170px;">
                <option value="Semua">Semua Status</option>
                <option value="Menunggu TTV">Menunggu TTV</option>
                <option value="Siap diperiksa">Siap diperiksa</option>
            </select>
            <button type="button" class="btn outline small" id="nurseResetBtn">Reset</button>
        </div>

        <div id="nurseQueueWrap" class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pasien</th>
                        <th>Poli</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
<tbody id="nurseQueueBody" data-clarity-mask="true"></tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Form Input TTV &amp; Anamnesis</h2>
        </div>

        <form id="nurseVitalsForm" data-validate="true" style="display:flex;flex-direction:column;gap:14px;">
            <div class="field">
                <label for="nvPatient">Pasien Terpilih</label>
                <select id="nvPatient" name="patient_id" required>
                    <option value="">Pilih pasien antrean...</option>
                </select>
            </div>

            <div class="form-grid" style="gap:12px;">
                <div class="field">
                    <label for="nvBp">Tekanan Darah (mmHg)</label>
                    <input type="text" id="nvBp" name="bp" placeholder="Contoh: 120/80" required>
                </div>
                <div class="field">
                    <label for="nvHr">Nadi (x/mnt)</label>
                    <input type="number" id="nvHr" name="hr" min="30" max="220" placeholder="Contoh: 80" required>
                </div>
                <div class="field">
                    <label for="nvTemp">Suhu Tubuh (&deg;C)</label>
                    <input type="number" step="0.1" id="nvTemp" name="temp" min="34" max="43" placeholder="Contoh: 36.7" required>
                </div>
                <div class="field">
                    <label for="nvSpo2">SpO2 (%)</label>
                    <input type="number" id="nvSpo2" name="spo2" min="50" max="100" placeholder="Contoh: 98" required>
                </div>
                <div class="field">
                    <label for="nvWeight">Berat Badan (kg)</label>
                    <input type="number" step="0.1" id="nvWeight" name="weight" min="1" max="300" placeholder="Contoh: 62">
                </div>
                <div class="field">
                    <label for="nvHeight">Tinggi Badan (cm)</label>
                    <input type="number" id="nvHeight" name="height" min="30" max="250" placeholder="Contoh: 165">
                </div>
            </div>

            <div class="field">
                <label for="nvNotes">Anamnesis Singkat / Catatan Perawat</label>
                <textarea id="nvNotes" name="notes" rows="3" placeholder="Keluhan tambahan, riwayat alergi obat, dll..." required></textarea>
            </div>

            <div class="form-actions" style="margin-top:6px;">
                <button type="submit" class="btn primary full" id="nurseSaveBtn" data-loading-text="Menyimpan TTV...">
                    Simpan &amp; Tandai Siap Diperiksa
                </button>
            </div>
        </form>
    </section>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const initialQueue = [
        { id: 1, no: 'A-001', rm: 'RM-00101', name: 'Rina Kusuma', age: 29, gender: 'P', allergy: 'Penisilin', dept: 'Poli Umum', status: 'Menunggu TTV', bp: '', hr: '', temp: '', spo2: '' },
        { id: 2, no: 'A-002', rm: 'RM-00102', name: 'Budi Santoso', age: 45, gender: 'L', allergy: '', dept: 'Poli Umum', status: 'Menunggu TTV', bp: '', hr: '', temp: '', spo2: '' },
        { id: 3, no: 'A-003', rm: 'RM-00103', name: 'Siti Aminah', age: 34, gender: 'P', allergy: 'Asam Mefenamat', dept: 'Poli Gigi', status: 'Menunggu TTV', bp: '', hr: '', temp: '', spo2: '' },
        { id: 4, no: 'A-004', rm: 'RM-00104', name: 'Dimas Pratama', age: 19, gender: 'L', allergy: '', dept: 'Poli Umum', status: 'Siap diperiksa', bp: '118/76', hr: '76', temp: '36.6', spo2: '99' }
    ];

    let queue = [...initialQueue];
    const bodyEl = document.getElementById('nurseQueueBody');
    const wrapEl = document.getElementById('nurseQueueWrap');
    const selectEl = document.getElementById('nvPatient');
    const searchEl = document.getElementById('nurseSearch');
    const filterEl = document.getElementById('nurseStatusFilter');

    function updateStats() {
        const waiting = queue.filter(i => i.status === 'Menunggu TTV').length;
        const ready = queue.filter(i => i.status === 'Siap diperiksa').length;
        document.getElementById('nurseStatWaiting').textContent = waiting;
        document.getElementById('nurseStatReady').textContent = ready;
        document.getElementById('nurseStatTotal').textContent = queue.length;
    }

    function syncSelect(selectedId = null) {
        const current = selectedId ?? selectEl.value;
        selectEl.innerHTML = '<option value="">Pilih pasien antrean...</option>' + queue.map(item =>
            `<option value="${item.id}">${item.no} — ${item.name} (${item.rm}) [${item.status}]</option>`
        ).join('');
        if (current) selectEl.value = String(current);
    }

    window.selectNursePatient = function (id) {
        const item = queue.find(x => x.id === id);
        if (!item) return;
        syncSelect(id);
        document.getElementById('nvBp').value = item.bp || '';
        document.getElementById('nvHr').value = item.hr || '';
        document.getElementById('nvTemp').value = item.temp || '';
        document.getElementById('nvSpo2').value = item.spo2 || '';
        document.getElementById('nvBp').focus();
    };

    function renderTable() {
        const q = searchEl.value.trim().toLowerCase();
        const st = filterEl.value;
        const filtered = queue.filter(item => {
            const matchQ = !q || item.name.toLowerCase().includes(q) || item.rm.toLowerCase().includes(q) || item.no.toLowerCase().includes(q);
            const matchS = st === 'Semua' || item.status === st;
            return matchQ && matchS;
        });

        if (filtered.length === 0) {
            bodyEl.innerHTML = `
                <tr><td colspan="5">
                    <div class="empty-state" style="padding:24px 12px;">
                        <div class="empty-state-icon">&#128269;</div>
                        <h3>Data antrean tidak ditemukan</h3>
                        <p>Coba ubah kata kunci pencarian atau reset filter status.</p>
                        <button type="button" class="btn outline small" id="nurseEmptyReset">Reset Filter</button>
                    </div>
                </td></tr>`;
            document.getElementById('nurseEmptyReset')?.addEventListener('click', () => {
                searchEl.value = '';
                filterEl.value = 'Semua';
                renderTable();
            });
            return;
        }

        bodyEl.innerHTML = filtered.map(item => {
            const badgeClass = item.status === 'Siap diperiksa' ? 'status-siap-diperiksa' : 'status-menunggu-ttv';
            const allergyHtml = item.allergy ? `<em class="allergy">&#9888; ${item.allergy}</em>` : '';
            const vitalsSub = item.bp ? `<small>TD ${item.bp} &middot; Nadi ${item.hr} &middot; ${item.temp}&deg;C</small>` : `<small>${item.rm} &middot; ${item.age} th</small>`;
            return `
                <tr>
                    <td><b>${item.no}</b></td>
                    <td><b>${item.name}</b> ${allergyHtml}${vitalsSub}</td>
                    <td>${item.dept}</td>
                    <td><span class="status ${badgeClass}">${item.status}</span></td>
                    <td>
                        <button type="button" class="btn outline small" onclick="selectNursePatient(${item.id})">
                            ${item.status === 'Siap diperiksa' ? 'Edit TTV' : 'Input TTV'}
                        </button>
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
                    <thead><tr><th>No.</th><th>Pasien</th><th>Poli</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="nurseQueueBody"></tbody>
                </table>`;
            renderTable();
        }, 350);
    }

    searchEl.addEventListener('input', renderTable);
    filterEl.addEventListener('change', renderTable);
    document.getElementById('nurseResetBtn').addEventListener('click', () => {
        searchEl.value = '';
        filterEl.value = 'Semua';
        refreshWithSkeleton();
    });
    document.getElementById('nurseRefreshBtn').addEventListener('click', refreshWithSkeleton);

    const form = document.getElementById('nurseVitalsForm');
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const id = Number(selectEl.value);
        const item = queue.find(x => x.id === id);
        if (!item) return;

        const btn = document.getElementById('nurseSaveBtn');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.classList.add('is-loading');
        btn.innerHTML = '<span class="btn-spinner"></span> Menyimpan TTV...';

        setTimeout(() => {
            item.bp = document.getElementById('nvBp').value.trim();
            item.hr = document.getElementById('nvHr').value.trim();
            item.temp = document.getElementById('nvTemp').value.trim();
            item.spo2 = document.getElementById('nvSpo2').value.trim();
            item.status = 'Siap diperiksa';

            btn.disabled = false;
            btn.classList.remove('is-loading');
            btn.innerHTML = origHtml;

            updateStats();
            syncSelect(id);
            renderTable();
            form.reset();

            if (window.ClinicUX) {
                window.ClinicUX.showToast('Tanda vital tersimpan. Status kunjungan siap diperiksa.', 'success');
            }
        }, 400);
    });

    updateStats();
    syncSelect();
    renderTable();
});
</script>
@endsection
