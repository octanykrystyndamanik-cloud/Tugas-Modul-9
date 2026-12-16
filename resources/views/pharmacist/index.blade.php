@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Apoteker (E-Resep &amp; Stok Obat)</div>
        <h1>Workspace Apoteker</h1>
        <p>Kelola e-resep masuk dari dokter, cek peringatan alergi, serahkan obat, dan pantau stok farmasi.</p>
    </div>
    <div class="head-buttons">
        <button type="button" class="btn outline" id="rxRefreshBtn">&#8635; Segarkan</button>
    </div>
</div>

<div class="role-note">
    Peran <b>Apoteker</b>: verifikasi resep obat &amp; alergi pasien, serahkan obat ke pasien (stok otomatis berkurang), dan pantau stok obat menipis.
</div>

<div class="stats-grid" style="margin-top:0;">
    <div class="stat-card">
        <span>Resep menunggu</span>
        <strong id="rxStatPending">2</strong>
        <small>Perlu disiapkan &amp; dicek</small>
    </div>
    <div class="stat-card">
        <span>Sudah diserahkan</span>
        <strong id="rxStatDone">1</strong>
        <small>Selesai hari ini</small>
    </div>
    <div class="stat-card">
        <span>Stok obat menipis</span>
        <strong id="rxStatLow">1</strong>
        <small>Perlu pengadaan ulang</small>
    </div>
    <div class="stat-card">
        <span>Total e-resep</span>
        <strong id="rxStatTotal">3</strong>
        <small>Hari ini</small>
    </div>
</div>

<div class="two-column" style="grid-template-columns: minmax(0, 1.35fr) minmax(320px, 1fr);">
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar E-Resep Hari Ini</h2>
        </div>

        <div class="filter-bar" style="flex-wrap:wrap;">
            <input type="search" id="rxSearch" placeholder="Cari nama pasien, No. RM, atau nama obat..." style="max-width:none;flex:1;min-width:180px;">
            <select id="rxStatusFilter" style="width:170px;">
                <option value="Semua">Semua Status</option>
                <option value="Menunggu">Menunggu</option>
                <option value="Diserahkan">Diserahkan</option>
            </select>
            <button type="button" class="btn outline small" id="rxResetBtn">Reset</button>
        </div>

        <div id="rxTableWrap" class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pasien</th>
                        <th>Obat &amp; Aturan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
<tbody id="rxTableBody" data-clarity-mask="true"></tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Stok Obat Cepat</h2>
        </div>

        <div class="table-wrap" style="margin-bottom:18px;">
            <table>
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th>Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
<tbody id="stockTableBody" data-clarity-mask="true"></tbody>
            </table>
        </div>

        <form id="restockForm" data-validate="true" style="border-top:1px solid #edf0f2;padding-top:14px;display:flex;flex-direction:column;gap:12px;">
            <b style="font-size:13px;color:#172b3a;">Tambah Stok Obat</b>
            <div class="form-grid" style="gap:10px;">
                <div class="field">
                    <label for="stockMedSelect">Obat</label>
                    <select id="stockMedSelect" name="med_id" required></select>
                </div>
                <div class="field">
                    <label for="stockQtyInput">Jumlah Tambah</label>
                    <input type="number" id="stockQtyInput" name="qty" min="1" max="1000" placeholder="Mis. 50" required>
                </div>
            </div>
            <button type="submit" class="btn outline full" id="restockBtn" data-loading-text="Memperbarui Stok...">
                + Tambah Stok
            </button>
        </form>
    </section>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const initialRx = [
        { id: 1, code: 'RX-011', rm: 'RM-00105', patient: 'Nurul Hidayah', allergy: 'Ibuprofen', doctor: 'dr. Andi Pratama', medId: 1, medName: 'Paracetamol 500mg', qty: 10, dose: '3x1 sesudah makan', status: 'Menunggu' },
        { id: 2, code: 'RX-012', rm: 'RM-00106', patient: 'Hendra Wijaya', allergy: 'Amoxicillin', doctor: 'dr. Andi Pratama', medId: 2, medName: 'OBH Sirup 100ml', qty: 1, dose: '3x1 sendok makan', status: 'Menunggu' },
        { id: 3, code: 'RX-013', rm: 'RM-00107', patient: 'Maya Sari', allergy: '', doctor: 'dr. Sari Utami', medId: 3, medName: 'Antasida Doen', qty: 12, dose: '3x1 sebelum makan', status: 'Diserahkan' }
    ];

    const initialStock = [
        { id: 1, name: 'Paracetamol 500mg', stock: 145, min: 30 },
        { id: 2, name: 'OBH Sirup 100ml', stock: 12, min: 15 },
        { id: 3, name: 'Antasida Doen', stock: 88, min: 25 }
    ];

    let prescriptions = [...initialRx];
    let stocks = [...initialStock];

    const rxBody = document.getElementById('rxTableBody');
    const rxWrap = document.getElementById('rxTableWrap');
    const stockBody = document.getElementById('stockTableBody');
    const stockSelect = document.getElementById('stockMedSelect');
    const searchEl = document.getElementById('rxSearch');
    const filterEl = document.getElementById('rxStatusFilter');

    function updateStats() {
        const pending = prescriptions.filter(r => r.status === 'Menunggu').length;
        const done = prescriptions.filter(r => r.status === 'Diserahkan').length;
        const low = stocks.filter(s => s.stock <= s.min).length;
        document.getElementById('rxStatPending').textContent = pending;
        document.getElementById('rxStatDone').textContent = done;
        document.getElementById('rxStatLow').textContent = low;
        document.getElementById('rxStatTotal').textContent = prescriptions.length;
    }

    function renderStock() {
        stockBody.innerHTML = stocks.map(s => {
            const isLow = s.stock <= s.min;
            const badge = isLow
                ? '<span class="status status-batal">Menipis</span>'
                : '<span class="status status-selesai">Aman</span>';
            return `<tr><td><b>${s.name}</b></td><td>${s.stock}</td><td>${badge}</td></tr>`;
        }).join('');

        const cur = stockSelect.value;
        stockSelect.innerHTML = stocks.map(s => `<option value="${s.id}">${s.name} (sisa ${s.stock})</option>`).join('');
        if (cur) stockSelect.value = cur;
    }

    window.dispenseRx = function (id) {
        const rx = prescriptions.find(x => x.id === id);
        if (!rx || rx.status === 'Diserahkan') return;

        const med = stocks.find(m => m.id === rx.medId);
        if (med && med.stock < rx.qty) {
            if (window.ClinicUX) window.ClinicUX.showToast('Stok obat tidak mencukupi untuk menyerahkan resep.', 'error');
            return;
        }
        if (med) med.stock -= rx.qty;
        rx.status = 'Diserahkan';

        renderStock();
        renderRx();
        updateStats();

        if (window.ClinicUX) {
            window.ClinicUX.showToast('Resep berhasil diserahkan dan stok diperbarui.', 'success');
        }
    };

    function renderRx() {
        const q = searchEl.value.trim().toLowerCase();
        const st = filterEl.value;
        const filtered = prescriptions.filter(r => {
            const matchQ = !q || r.patient.toLowerCase().includes(q) || r.rm.toLowerCase().includes(q) || r.code.toLowerCase().includes(q) || r.medName.toLowerCase().includes(q);
            const matchS = st === 'Semua' || r.status === st;
            return matchQ && matchS;
        });

        if (filtered.length === 0) {
            rxBody.innerHTML = `
                <tr><td colspan="5">
                    <div class="empty-state" style="padding:24px 12px;">
                        <div class="empty-state-icon">&#128138;</div>
                        <h3>E-resep tidak ditemukan</h3>
                        <p>Coba ubah kata kunci pencarian atau reset filter status resep.</p>
                        <button type="button" class="btn outline small" id="rxEmptyReset">Reset Filter</button>
                    </div>
                </td></tr>`;
            document.getElementById('rxEmptyReset')?.addEventListener('click', () => {
                searchEl.value = '';
                filterEl.value = 'Semua';
                renderRx();
            });
            return;
        }

        rxBody.innerHTML = filtered.map(r => {
            const allergyBadge = r.allergy ? `<em class="allergy">&#9888; Alergi ${r.allergy}</em>` : '';
            const statusBadge = r.status === 'Diserahkan' ? 'status-selesai' : 'status-menunggu-ttv';
            const btnHtml = r.status === 'Menunggu'
                ? `<button type="button" class="btn primary small" onclick="dispenseRx(${r.id})">Serahkan</button>`
                : `<span style="color:#617789;font-size:11px;">Selesai</span>`;

            return `
                <tr>
                    <td><b>${r.code}</b></td>
                    <td><b>${r.patient}</b> ${allergyBadge}<small>${r.rm} &middot; ${r.doctor}</small></td>
                    <td><b>${r.medName}</b> (${r.qty})<small>${r.dose}</small></td>
                    <td><span class="status ${statusBadge}">${r.status}</span></td>
                    <td>${btnHtml}</td>
                </tr>`;
        }).join('');
    }

    function refreshRxWithSkeleton() {
        if (!window.ClinicUX) return renderRx();
        window.ClinicUX.showTableSkeleton(rxWrap, 4);
        setTimeout(() => {
            rxWrap.innerHTML = `
                <table>
                    <thead><tr><th>Kode</th><th>Pasien</th><th>Obat &amp; Aturan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="rxTableBody"></tbody>
                </table>`;
            renderRx();
        }, 350);
    }

    searchEl.addEventListener('input', renderRx);
    filterEl.addEventListener('change', renderRx);
    document.getElementById('rxResetBtn').addEventListener('click', () => {
        searchEl.value = '';
        filterEl.value = 'Semua';
        refreshRxWithSkeleton();
    });
    document.getElementById('rxRefreshBtn').addEventListener('click', refreshRxWithSkeleton);

    const restockForm = document.getElementById('restockForm');
    restockForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const medId = Number(stockSelect.value);
        const qty = Number(document.getElementById('stockQtyInput').value);
        const med = stocks.find(m => m.id === medId);
        if (!med || qty <= 0) return;

        med.stock += qty;
        document.getElementById('stockQtyInput').value = '';
        renderStock();
        updateStats();

        if (window.ClinicUX) {
            window.ClinicUX.showToast('Stok obat berhasil diperbarui.', 'success');
        }
    });

    renderStock();
    renderRx();
    updateStats();
});
</script>
@endsection
