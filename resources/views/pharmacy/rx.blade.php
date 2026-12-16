@extends('layouts.app')

@section('content')

@php
    $isPharmacist = session('user_role') === 'apoteker';
    $rxJson = $prescriptions->map(function ($rx) {
        return [
            'db_id' => $rx->id,
            'id' => $rx->code,
            'patient' => $rx->patient?->name ?? '-',
            'allergy' => $rx->patient?->drug_allergy ?? '',
            'doctor' => $rx->doctor?->name ?? '-',
            'time' => $rx->created_at?->format('H:i') ?? '-',
            'status' => $rx->status,
            'status_url' => route('rx.status', $rx),
            'medicines' => $rx->items->map(function ($it) {
                return [
                    'name' => $it->medicine_name,
                    'dose' => $it->dose,
                    'rule' => $it->rule,
                    'qty' => $it->quantity,
                    'stock' => $it->medicine?->stock,
                ];
            })->values(),
        ];
    })->values();
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; E-Resep</div>
        <h1>E-Resep</h1>
        <p>
            {{ $isPharmacist
                ? 'Terima, cek alergi, siapkan, dan serahkan resep elektronik dari dokter.'
                : 'Pantau status e-resep yang dikirim ke apotek (hanya lihat).' }}
        </p>
    </div>

    @if($isPharmacist)
        <div class="head-buttons">
            <a href="{{ route('stock.index') }}" class="btn outline">Kelola Stok Obat</a>
        </div>
    @endif
</div>

<div class="stats-grid" style="margin-top:0;">
    <div class="stat-card"><span>Menunggu</span><strong id="rxWait">0</strong><small>Perlu diproses</small></div>
    <div class="stat-card"><span>Disiapkan</span><strong id="rxPrep">0</strong><small>Sedang diracik</small></div>
    <div class="stat-card"><span>Siap diserahkan</span><strong id="rxReady">0</strong><small>Menunggu pasien</small></div>
    <div class="stat-card"><span>Diserahkan</span><strong id="rxDone">0</strong><small>Selesai</small></div>
</div>

<section class="panel" data-clarity-mask="true">
    <div class="filter-bar" style="flex-wrap:wrap;">
        <input type="search" id="rxSearch" value="{{ request('q') }}" placeholder="Cari pasien, nomor resep, atau nama obat..." style="max-width:none;flex:1;min-width:180px;">

        <select id="rxFilter" style="width:175px;">
            <option value="Semua">Semua Status</option>
            <option value="Menunggu">Menunggu</option>
            <option value="Disiapkan">Disiapkan</option>
            <option value="Siap">Siap</option>
            <option value="Diserahkan">Diserahkan</option>
            <option value="Dikembalikan">Dikembalikan</option>
        </select>

        <button type="button" class="btn outline small" id="rxReset">Reset</button>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Resep</th>
                    <th>Pasien</th>
                    <th>Dokter</th>
                    <th>Masuk</th>
                    <th>Obat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="rxBody"></tbody>
        </table>
    </div>
</section>

<div id="rxOverlay" class="rx-overlay"></div>

<aside id="rxDetail" class="rx-detail" data-clarity-mask="true">
    <div class="rx-detail-header">
        <h2 id="detailTitle">Detail Resep</h2>
        <button type="button" class="btn outline small" id="closeDetail">Tutup</button>
    </div>
    <div id="detailContent"></div>
</aside>

<style>
    .rx-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, .45); z-index: 9998; display: none; }
    .rx-overlay.active { display: block; }
    .rx-detail { position: fixed; top: 0; left: 0; width: 380px; max-width: 90%; height: 100vh; background: #fff; z-index: 9999; padding: 22px; overflow-y: auto; box-shadow: 5px 0 20px rgba(0, 0, 0, .15); transform: translateX(-105%); transition: transform .3s ease; }
    .rx-detail.active { transform: translateX(0); }
    .rx-detail-header { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 20px; }
    .rx-detail-header h2 { font-size: 18px; margin: 0; }
    .rx-detail-info { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #e1e7eb; font-size: 13px; }
    .rx-detail-info span { color: #617789; }
    .rx-detail-info strong { text-align: right; }
    .rx-medicine { padding: 12px 0; border-bottom: 1px solid #e1e7eb; font-size: 13px; }
    .rx-medicine strong { display: block; margin-bottom: 5px; }
    .rx-allergy { background: #fff0f0; color: #a52a2a; padding: 10px; border-radius: 7px; font-size: 12px; margin-top: 12px; }
    .rx-detail-actions { display: flex; flex-direction: column; gap: 8px; margin-top: 20px; }
    .rx-detail-actions button { width: 100%; }
    @media(max-width: 600px) { .rx-detail { width: 320px; } }
</style>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const isPharmacist = @json($isPharmacist);
    const csrfToken = @json(csrf_token());
    const rxList = @json($rxJson);

    const body = document.getElementById('rxBody');
    const search = document.getElementById('rxSearch');
    const filter = document.getElementById('rxFilter');
    const detail = document.getElementById('rxDetail');
    const overlay = document.getElementById('rxOverlay');

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function badgeClass(status) {
        if (status === 'Diserahkan' || status === 'Siap') return 'status-selesai';
        if (status === 'Disiapkan') return 'status-diperiksa';
        if (status === 'Dikembalikan') return 'status-batal';
        return 'status-menunggu-ttv';
    }

    function updateStats() {
        document.getElementById('rxWait').textContent = rxList.filter(r => r.status === 'Menunggu').length;
        document.getElementById('rxPrep').textContent = rxList.filter(r => r.status === 'Disiapkan').length;
        document.getElementById('rxReady').textContent = rxList.filter(r => r.status === 'Siap').length;
        document.getElementById('rxDone').textContent = rxList.filter(r => r.status === 'Diserahkan').length;
    }

    function render() {
        updateStats();
        const q = search.value.trim().toLowerCase();
        const st = filter.value;

        const filtered = rxList.filter(r => {
            const medicineNames = r.medicines.map(m => m.name).join(' ');
            return (
                (!q || (r.id + ' ' + r.patient + ' ' + medicineNames).toLowerCase().includes(q)) &&
                (st === 'Semua' || r.status === st)
            );
        });

        if (!filtered.length) {
            body.innerHTML = `
                <tr><td colspan="7">
                    <div class="empty-state" style="padding:20px;">
                        <h3>Tidak ada resep</h3>
                        <p>Ubah kata kunci atau reset filter.</p>
                    </div>
                </td></tr>`;
            return;
        }

        body.innerHTML = filtered.map(r => `
            <tr>
                <td><b>${esc(r.id)}</b></td>
                <td>
                    <b>${esc(r.patient)}</b>
                    ${r.allergy ? `<br><em class="allergy">&#9888; Alergi ${esc(r.allergy)}</em>` : ''}
                </td>
                <td>${esc(r.doctor)}</td>
                <td>${esc(r.time)}</td>
                <td>${r.medicines.length} item</td>
                <td><span class="status ${badgeClass(r.status)}">${esc(r.status)}</span></td>
                <td>
                    <button type="button" class="btn outline small" onclick="showRxDetail(${r.db_id})">Detail</button>
                </td>
            </tr>`).join('');
    }

    window.showRxDetail = function (dbId) {
        const r = rxList.find(x => x.db_id === dbId);
        if (!r) return;

        document.getElementById('detailTitle').textContent = `${r.id} · ${r.patient}`;

        const allergyHTML = r.allergy
            ? `<div class="rx-allergy">&#9888; Pasien memiliki riwayat alergi <strong>${esc(r.allergy)}</strong>. Periksa komposisi obat sebelum diserahkan.</div>`
            : '';

        const medicineHTML = r.medicines.map(m => {
            const stockLabel = m.stock === null || m.stock === undefined
                ? 'Obat luar katalog'
                : (m.stock >= m.qty ? `Cukup (${m.stock})` : `Kurang (${m.stock})`);
            return `
                <div class="rx-medicine">
                    <strong>${esc(m.name)}</strong>
                    <div class="rx-detail-info"><span>Dosis</span><b>${esc(m.dose)}</b></div>
                    <div class="rx-detail-info"><span>Aturan</span><b>${esc(m.rule)}</b></div>
                    <div class="rx-detail-info"><span>Jumlah</span><b>${esc(m.qty)}</b></div>
                    <div class="rx-detail-info"><span>Stok</span><b>${esc(stockLabel)}</b></div>
                </div>`;
        }).join('');

        let actionHTML = '';
        if (isPharmacist) {
            if (r.status === 'Menunggu') {
                actionHTML = `
                    <button type="button" class="btn primary" onclick="nextRx(${r.db_id}, 'Disiapkan', this)">Mulai Siapkan Resep</button>
                    <button type="button" class="btn outline" style="color:#b42318;border-color:#f6c6c1;" onclick="nextRx(${r.db_id}, 'Dikembalikan', this)">Kembalikan ke Dokter</button>`;
            } else if (r.status === 'Disiapkan') {
                actionHTML = `<button type="button" class="btn primary" onclick="nextRx(${r.db_id}, 'Siap', this)">Tandai Siap Diserahkan</button>`;
            } else if (r.status === 'Siap') {
                actionHTML = `<button type="button" class="btn primary" onclick="nextRx(${r.db_id}, 'Diserahkan', this)">Serahkan Obat &amp; Potong Stok</button>`;
            }
        }

        document.getElementById('detailContent').innerHTML = `
            <span class="status ${badgeClass(r.status)}">${esc(r.status)}</span>
            ${allergyHTML}
            <div style="margin-top:18px;">
                <div class="rx-detail-info"><span>Dokter</span><strong>${esc(r.doctor)}</strong></div>
                <div class="rx-detail-info"><span>Masuk</span><strong>${esc(r.time)}</strong></div>
            </div>
            <h3 style="font-size:14px;margin:22px 0 10px;">Daftar Obat</h3>
            ${medicineHTML || '<p style="font-size:12px;color:#617789;">Belum ada rincian obat.</p>'}
            <div class="rx-detail-actions">${actionHTML}</div>`;

        detail.classList.add('active');
        overlay.classList.add('active');
    };

    function closeDetail() {
        detail.classList.remove('active');
        overlay.classList.remove('active');
    }

    document.getElementById('closeDetail').addEventListener('click', closeDetail);
    overlay.addEventListener('click', closeDetail);

    window.nextRx = async function (dbId, nextStatus, btn) {
        const r = rxList.find(x => x.db_id === dbId);
        if (!r) return;

        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Memproses...';
        }

        try {
            const res = await fetch(r.status_url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ status: nextStatus })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                if (window.ClinicUX) window.ClinicUX.showToast('Gagal memperbarui status resep.', 'error');
                if (btn) btn.disabled = false;
                return;
            }

            r.status = nextStatus;
            render();
            closeDetail();
            if (window.ClinicUX) window.ClinicUX.showToast('Status resep berhasil diperbarui.', 'success');

            if (nextStatus === 'Diserahkan') {
                setTimeout(() => window.location.reload(), 650);
            }
        } catch (err) {
            if (window.ClinicUX) window.ClinicUX.showToast('Gagal terhubung ke server.', 'error');
            if (btn) btn.disabled = false;
        }
    };

    search.addEventListener('input', render);
    filter.addEventListener('change', render);
    document.getElementById('rxReset').addEventListener('click', () => {
        search.value = '';
        filter.value = 'Semua';
        render();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDetail();
    });

    render();
});
</script>

@endsection
