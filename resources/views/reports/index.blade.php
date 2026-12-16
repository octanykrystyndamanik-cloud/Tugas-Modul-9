@extends('layouts.app')

@section('content')
@php
    $role = session('user_role', 'resepsionis');
    $todayLabel = now()->translatedFormat('d M Y');
    $usageSummaryText = $medicineUsage->map(fn ($u) => $u->medicine_name . ' (' . $u->total_qty . ')')->implode(', ') ?: '-';
    $lowSummaryText = $lowStocks->map(fn ($m) => $m->name . ' (' . $m->stock . ')')->implode(', ') ?: 'Tidak ada';
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Laporan Harian</div>
        <h1>Laporan Harian</h1>
        <p>{{ $todayLabel }} &middot; {{ $role === 'apoteker' ? 'Ringkasan farmasi dan pemakaian obat dari database.' : 'Ringkasan aktivitas kunjungan klinik hari ini.' }}</p>
    </div>
    <div class="head-buttons">
        <button type="button" class="btn outline" onclick="window.print()">Cetak</button>
        <button type="button" class="btn primary" id="copyReportBtn">Salin Ringkasan</button>
    </div>
</div>

@if($role === 'apoteker')
    <div class="stats-grid" style="margin-top:0;">
        <div class="stat-card">
            <span>Resep masuk</span>
            <strong>{{ $rxTotal }}</strong>
            <small>Total tercatat</small>
        </div>
        <div class="stat-card">
            <span>Diserahkan</span>
            <strong>{{ $rxDispensed }}</strong>
            <small>Selesai</small>
        </div>
        <div class="stat-card">
            <span>Dikembalikan</span>
            <strong>{{ $rxReturned }}</strong>
            <small>Ke dokter</small>
        </div>
        <div class="stat-card">
            <span>Stok menipis</span>
            <strong>{{ $lowStocks->count() }}</strong>
            <small>Perlu dipesan</small>
        </div>
    </div>

    <div class="two-column" style="grid-template-columns: minmax(0, 1.35fr) minmax(280px, 1fr);">
        <section class="panel">
            <div class="panel-head">
                <h2>Pemakaian Obat (Resep Diserahkan)</h2>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Obat</th>
                            <th>Jumlah Keluar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($medicineUsage as $u)
                            <tr>
                                <td><b>{{ $u->medicine_name }}</b></td>
                                <td>{{ $u->total_qty }} unit</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="text-align:center;color:#617789;padding:20px;">Belum ada pemakaian obat tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Stok Menipis</h2>
                <a href="{{ route('stock.index') }}">Kelola stok &rarr;</a>
            </div>
            <div class="table-wrap">
                <table>
                    <tbody>
                        @forelse($lowStocks as $m)
                            <tr>
                                <td><b>{{ $m->name }}</b><small>Minimum {{ $m->min_stock }}</small></td>
                                <td><span class="status status-batal">{{ $m->stock }} tersisa</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="text-align:center;color:#267447;padding:20px;">Semua stok obat aman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@else
    <div class="stats-grid" style="margin-top:0;">
        <div class="stat-card">
            <span>Total kunjungan</span>
            <strong>{{ $totalVisits }}</strong>
            <small>Semua poli hari ini</small>
        </div>
        <div class="stat-card">
            <span>Selesai</span>
            <strong>{{ $doneVisits }}</strong>
            <small>Pemeriksaan tuntas</small>
        </div>
        <div class="stat-card">
            <span>Belum hadir</span>
            <strong>{{ $absentVisits }}</strong>
            <small>Belum check-in</small>
        </div>
        <div class="stat-card">
            <span>Data pasien</span>
            <strong>{{ $totalPatients }}</strong>
            <small>Terdaftar di sistem</small>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Catatan</h2>
        </div>
        <p class="muted">Halaman ini sudah terhubung langsung ke database MySQL. Laporan dapat dicetak langsung atau disalin ringkasannya melalui tombol di atas.</p>
    </section>
@endif

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const isPharmacist = @json($role === 'apoteker');
    const summaryText = isPharmacist
        ? [
            'Laporan Farmasi ({{ $todayLabel }})',
            'Resep masuk: {{ $rxTotal }}',
            'Diserahkan: {{ $rxDispensed }}',
            'Dikembalikan: {{ $rxReturned }}',
            'Pemakaian obat: {{ $usageSummaryText }}',
            'Stok menipis: {{ $lowSummaryText }}'
        ].join('\n')
        : [
            'Laporan Kunjungan ({{ $todayLabel }})',
            'Total kunjungan: {{ $totalVisits }}',
            'Selesai: {{ $doneVisits }}',
            'Belum hadir: {{ $absentVisits }}',
            'Total data pasien: {{ $totalPatients }}'
        ].join('\n');

    document.getElementById('copyReportBtn').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(summaryText);
            if (window.ClinicUX) window.ClinicUX.showToast('Ringkasan laporan berhasil disalin.', 'success');
        } catch (err) {
            if (window.ClinicUX) window.ClinicUX.showToast('Gagal menyalin otomatis. Gunakan tombol Cetak.', 'error');
        }
    });
});
</script>
@endsection