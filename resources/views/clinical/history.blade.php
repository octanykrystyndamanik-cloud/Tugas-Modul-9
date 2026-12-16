@extends('layouts.app')

@section('content')
@php
    $recordsJson = $records->map(function ($r) {
        return [
            'kj' => $r->record_code,
            'name' => $r->patient?->name ?? '-',
            'date' => ($r->examined_at ?? $r->created_at)?->translatedFormat('d M Y') ?? '-',
            'doc' => $r->doctor?->name ?? 'dr. Andika Pratama',
            'poli' => $r->department_name ?? 'Umum',
            'allergy' => $r->patient?->drug_allergy ?? '',
            'dx' => $r->diagnosis,
            'complaint' => $r->complaint,
            'physical' => $r->physical_exam ?: '-',
            'action' => $r->action_education ?: '-',
            'ttv' => $r->ttv_summary ?: '-',
            'rx' => $r->rx_summary ?: '-',
        ];
    })->values();
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Riwayat Medis</div>
        <h1>Riwayat Medis</h1>
        <p>Riwayat kunjungan, hasil pemeriksaan, diagnosis, dan resep pasien tersimpan di database.</p>
    </div>
    <div class="head-buttons">
        <a href="{{ route('patients.index') }}" class="btn outline">Data Pasien</a>
        <button type="button" class="btn outline" onclick="window.print()">Cetak</button>
    </div>
</div>

<section class="panel" style="margin-bottom:18px;">
    <div class="filter-bar" style="flex-wrap:wrap;">
        <select id="histPatientFilter" style="width:220px;">
            <option value="">Semua pasien</option>
            @foreach($patients as $p)
                <option value="{{ $p->name }}">{{ $p->name }}</option>
            @endforeach
        </select>

        <input type="search" id="histSearch" placeholder="Cari diagnosis atau nama obat..." style="max-width:none;flex:1;min-width:180px;">

        <button type="button" class="btn outline small" id="histReset">Reset</button>
    </div>
</section>

<div class="two-column" style="grid-template-columns:minmax(280px,1fr) minmax(0,1.45fr);">
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar Kunjungan</h2>
        </div>
        <div id="histList" data-clarity-mask="true" style="display:flex;flex-direction:column;gap:10px;"></div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Detail Rekam Medis</h2>
        </div>
        <div id="histDetail" data-clarity-mask="true">
            <p style="color:#617789;font-size:13px;">Pilih kunjungan di sebelah kiri untuk melihat detail rekam medis.</p>
        </div>
    </section>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const records = @json($recordsJson);

    let selectedKj = records.length ? records[0].kj : null;
    const listEl = document.getElementById('histList');
    const detailEl = document.getElementById('histDetail');
    const patFilter = document.getElementById('histPatientFilter');
    const searchEl = document.getElementById('histSearch');

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function render() {
        const p = patFilter.value;
        const q = searchEl.value.trim().toLowerCase();

        const filtered = records.filter(r =>
            (!p || r.name === p) &&
            (!q || (r.dx + ' ' + r.rx + ' ' + r.name + ' ' + r.kj).toLowerCase().includes(q))
        );

        if (!filtered.length) {
            listEl.innerHTML = `
                <div class="empty-state" style="padding:20px 10px;">
                    <h3>Belum ada riwayat</h3>
                    <p>Tidak ada kunjungan yang cocok dengan filter.</p>
                </div>`;
            detailEl.innerHTML = `<p style="color:#617789;font-size:13px;">Tidak ada detail rekam medis yang ditemukan.</p>`;
            return;
        }

        if (!filtered.some(r => r.kj === selectedKj)) {
            selectedKj = filtered[0].kj;
        }

        listEl.innerHTML = filtered.map(r => {
            const active = r.kj === selectedKj
                ? 'border:2px solid #0b5d97;background:#f3f9fd;'
                : 'border:1px solid #d6e1ea;background:#fff;';
            return `
                <button type="button" onclick="selectHist('${esc(r.kj)}')" style="text-align:left;padding:12px;border-radius:10px;cursor:pointer;width:100%;${active}">
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:#617789;">
                        <b>${esc(r.date)}</b>
                        <span>Poli ${esc(r.poli)}</span>
                    </div>
                    <div style="font-weight:700;margin:4px 0 2px;color:#12283b;">${esc(r.name)}</div>
                    <div style="font-size:12px;color:#526b7c;">${esc(r.dx)}</div>
                </button>`;
        }).join('');

        const s = filtered.find(r => r.kj === selectedKj);
        const allergyHtml = s.allergy
            ? `<div class="warning-box" style="margin-bottom:15px;">&#9888; <strong>Alergi Obat: ${esc(s.allergy)}</strong></div>`
            : `<div style="background:#f0f9f4;color:#267447;padding:10px 12px;border-radius:8px;margin-bottom:15px;font-size:13px;">Tidak ada riwayat alergi obat.</div>`;

        detailEl.innerHTML = `
            ${allergyHtml}
            <div style="margin-bottom:18px;">
                <h3 style="margin:0 0 6px;color:#12283b;">${esc(s.name)} &middot; ${esc(s.date)}</h3>
                <div style="font-size:12px;color:#617789;">${esc(s.kj)} &middot; ${esc(s.doc)} &middot; Poli ${esc(s.poli)}</div>
            </div>
            <div class="table-wrap">
                <table style="width:100%;">
                    <tbody>
                        <tr><td style="width:150px;color:#617789;">TTV</td><td><strong>${esc(s.ttv)}</strong></td></tr>
                        <tr><td style="color:#617789;">Keluhan</td><td>${esc(s.complaint)}</td></tr>
                        <tr><td style="color:#617789;">Pemeriksaan Fisik</td><td>${esc(s.physical)}</td></tr>
                        <tr><td style="color:#617789;">Diagnosis</td><td><strong>${esc(s.dx)}</strong></td></tr>
                        <tr><td style="color:#617789;">Tindakan / Edukasi</td><td>${esc(s.action)}</td></tr>
                        <tr><td style="color:#617789;">Resep Obat</td><td>${esc(s.rx)}</td></tr>
                    </tbody>
                </table>
            </div>`;
    }

    window.selectHist = function (kj) {
        selectedKj = kj;
        render();
    };

    patFilter.addEventListener('change', render);
    searchEl.addEventListener('input', render);
    document.getElementById('histReset').addEventListener('click', () => {
        patFilter.value = '';
        searchEl.value = '';
        render();
    });

    render();
});
</script>
@endsection
