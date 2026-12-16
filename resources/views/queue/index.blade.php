@extends('layouts.app')

@section('content')

@php
    $role = session('user_role', 'resepsionis');
    $hasFilter = filled($q)
        || ($department && $department !== 'Semua')
        || ($status && $status !== 'Semua');
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            &rsaquo; Antrean
        </div>
        <h1>Antrean Hari Ini</h1> // LETAKNYA DISINI YA 
        <p>
            {{ $counts['Semua'] }} pasien
            &middot; {{ $counts['Menunggu TTV'] }} menunggu TTV
            &middot; {{ $counts['Siap diperiksa'] }} siap diperiksa
            &middot; diperbarui {{ now()->format('H:i') }}
        </p>
    </div>

    <div class="head-buttons">
        <a class="btn outline" href="{{ route('queue.index') }}" data-skeleton-click="#queueTableWrap">
            &#8635; Segarkan
        </a>
        @if($role === 'resepsionis')
            <a class="btn primary" href="{{ route('visits.create') }}">+ Tambah ke Antrean</a>
        @elseif($role === 'perawat')
            <a class="btn primary" href="{{ route('ttv.index') }}">Input Tanda Vital</a>
        @elseif($role === 'dokter')
            <a class="btn primary" href="{{ route('exam.index') }}">Halaman Pemeriksaan</a>
        @endif
    </div>
</div>

<div class="role-note">
    @if($role === 'dokter')
        Peran <b>Dokter</b>: panggil dan periksa pasien berstatus <b>Siap diperiksa</b>, catat rekam medis, lalu selesaikan kunjungan.
    @elseif($role === 'perawat')
        Peran <b>Perawat</b>: terima pasien yang sudah <b>Check-in (Menunggu TTV)</b>, catat tanda vital di halaman TTV hingga berstatus <b>Siap diperiksa</b>.
    @else
        Peran <b>Resepsionis</b> dapat: check-in pasien, tambah kunjungan, cek detail, dan batalkan antrean. Tidak dapat memeriksa pasien.
    @endif
</div>

<div class="filter-bar queue-filter">
    <form method="GET" action="{{ route('queue.index') }}" class="queue-form" data-skeleton-target="#queueTableWrap">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau nomor rekam medis">

        <select name="department" aria-label="Filter poli">
            <option value="Semua">Semua Poli</option>
            @foreach($departments as $d)
                <option value="{{ $d->id }}" {{ (string)$department === (string)$d->id ? 'selected' : '' }}>
                    {{ $d->name }}
                </option>
            @endforeach
        </select>

        <select name="status" aria-label="Filter status">
            <option value="Semua">Semua Status</option>
            @foreach(['Dipanggil','Diperiksa','Siap diperiksa','Menunggu TTV','Belum hadir','Selesai','Batal'] as $s)
                <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
        </select>

        <button class="btn outline" type="submit">Filter</button>

        @if($hasFilter)
            <a class="btn outline" href="{{ route('queue.index') }}" data-skeleton-click="#queueTableWrap">Reset</a>
        @endif
    </form>

    <div class="status-tabs">
        @foreach($counts as $label => $count)
            <a
                class="tab {{ ($status === $label || (!$status && $label === 'Semua')) ? 'selected' : '' }}"
                data-skeleton-click="#queueTableWrap"
                href="{{ route('queue.index', array_filter([
                    'status' => $label === 'Semua' ? null : $label,
                    'q' => $q,
                    'department' => $department !== 'Semua' ? $department : null
                ])) }}"
            >
                {{ $label }} {{ $count }}
            </a>
        @endforeach
    </div>
</div>

<section class="panel queue-panel">
    <div id="queueTableWrap" class="table-wrap">
        <table class="queue-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Pasien</th>
                    <th>Poli / Dokter</th>
                    <th>Jadwal</th>
                    <th>Tunggu</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody data-clarity-mask="true">
                @forelse($visits as $visit)
                    @php
                        $waitMins = $visit->checked_in_at ? (int) abs($visit->checked_in_at->diffInMinutes(now())) : null;
                    @endphp
                    <tr>
                        <td><b>A-{{ str_pad($visit->queue_number, 3, '0', STR_PAD_LEFT) }}</b></td>
                        <td>
                            <b>{{ $visit->patient->name }}</b>
                            <small>
                                {{ $visit->patient->age }} th &middot; {{ $visit->patient->gender }} &middot; {{ $visit->patient->guarantor }}
                                @if($visit->patient->drug_allergy)
                                    <em class="allergy">&#9888; {{ $visit->patient->drug_allergy }}</em>
                                @endif
                            </small>
                        </td>
                        <td>
                            {{ $visit->department->name }}
                            <small>{{ $visit->doctor->name }}</small>
                        </td>
                        <td>{{ substr($visit->schedule, 0, 5) }}</td>
                        <td>{{ $visit->status === 'Belum hadir' || $waitMins === null ? '&mdash;' : $waitMins . ' mnt' }}</td>
                        <td>
                            <span class="status status-{{ str($visit->status)->slug() }}">
                                {{ $visit->status }}
                            </span>
                        </td>
                        <td class="actions">
                            @if($visit->status === 'Belum hadir' && in_array($role, ['resepsionis', 'perawat']))
                                <form method="POST" action="{{ route('visits.transition') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <input type="hidden" name="action" value="checkin">
                                    <button class="btn primary small" type="submit" data-loading-text="Check-in...">Check-in</button>
                                </form>
                            @elseif($visit->status === 'Menunggu TTV' && $role === 'perawat')
                                <form method="POST" action="{{ route('ttv.select') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <button type="submit" class="btn primary small">Input TTV</button>
                                </form>
                            @elseif(in_array($visit->status, ['Siap diperiksa', 'Dipanggil']) && $role === 'dokter')
                                <form method="POST" action="{{ route('visits.transition') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <input type="hidden" name="action" value="start_exam">
                                    <button class="btn primary small" type="submit" data-loading-text="Memulai...">Periksa</button>
                                </form>
                            @elseif($visit->status === 'Diperiksa' && $role === 'dokter')
                                <form method="POST" action="{{ route('exam.select') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <button type="submit" class="btn primary small">Lanjutkan</button>
                                </form>
                            @endif

                            <button type="button" class="btn outline small" onclick="openVisitDetail('visit-{{ $loop->index }}')">
                                Detail
                            </button>
                        </td>
                    </tr>

                    <template id="visit-{{ $loop->index }}">
                        <div class="detail-patient-header" data-clarity-mask="true">
                            <h2>A-{{ str_pad($visit->queue_number, 3, '0', STR_PAD_LEFT) }} - {{ $visit->patient->name }}</h2>
                            <span class="status status-{{ str($visit->status)->slug() }}">{{ $visit->status }}</span>
                        </div>

                        <div class="detail-section" data-clarity-mask="true">
                            <div class="detail-row">
                                <span>Usia / JK</span>
                                <strong>{{ $visit->patient->age }} th &middot; {{ $visit->patient->gender }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Nomor Rekam Medis</span>
                                <strong>{{ $visit->patient->medical_record_number ?? '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Poli / Dokter</span>
                                <strong>{{ $visit->department->name }} - {{ $visit->doctor->name }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Jadwal</span>
                                <strong>{{ substr($visit->schedule, 0, 5) }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Penjamin</span>
                                <strong>{{ $visit->patient->guarantor ?? '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Alergi Obat</span>
                                <strong>{{ $visit->patient->drug_allergy ?: 'Tidak ada' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Keluhan</span>
                                <strong>{{ $visit->complaint ?: '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Waktu Tunggu</span>
                                <strong>{{ $waitMins !== null ? $waitMins . ' menit' : '-' }}</strong>
                            </div>
                        </div>

                        <div class="detail-section" data-clarity-mask="true">
                            <h3>Tanda Vital (TTV)</h3>
                            <div class="detail-row">
                                <span>Tekanan darah</span>
                                <strong>{{ $visit->vitalSign?->blood_pressure ? $visit->vitalSign->blood_pressure . ' mmHg' : '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Nadi</span>
                                <strong>{{ $visit->vitalSign?->pulse ? $visit->vitalSign->pulse . ' x/mnt' : '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Suhu</span>
                                <strong>{{ $visit->vitalSign?->temperature ? $visit->vitalSign->temperature . ' °C' : '-' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>BB / TB</span>
                                <strong>{{ $visit->vitalSign?->weight_height ?: '-' }}</strong>
                            </div>
                        </div>

                        <div class="detail-section" data-clarity-mask="true">
                            <h3>Riwayat Status</h3>
                            <div class="detail-row">
                                <span>{{ $visit->created_at?->format('H:i') ?? '-' }}</span>
                                <strong>Terdaftar</strong>
                            </div>
                            @if($visit->checked_in_at)
                                <div class="detail-row">
                                    <span>{{ $visit->checked_in_at->format('H:i') }}</span>
                                    <strong>Check-in</strong>
                                </div>
                            @endif
                            <div class="detail-row">
                                <span>Status sekarang</span>
                                <strong>{{ $visit->status }}</strong>
                            </div>
                        </div>

                        <div class="detail-section" data-clarity-mask="true">
                            <h3>Aksi</h3>

                            @if($role === 'perawat' && in_array($visit->status, ['Menunggu TTV', 'Siap diperiksa']))
                                <form method="POST" action="{{ route('ttv.select') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <button type="submit" class="btn primary detail-action">Input / Ubah Tanda Vital</button>
                                </form>
                            @endif

                            @if($role === 'dokter' && in_array($visit->status, ['Siap diperiksa', 'Dipanggil', 'Diperiksa']))
                                <form method="POST" action="{{ route('visits.transition') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <input type="hidden" name="action" value="start_exam">
                                    <button type="submit" class="btn primary detail-action">
                                        {{ $visit->status === 'Diperiksa' ? 'Lanjutkan Pemeriksaan' : 'Mulai Pemeriksaan' }}
                                    </button>
                                </form>
                            @endif

                            @if($role === 'dokter' && !in_array($visit->status, ['Selesai', 'Batal']))
                                <form method="POST" action="{{ route('visits.transition') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn outline detail-action">Tandai Selesai</button>
                                </form>
                            @endif

                            @if($role === 'resepsionis' && !in_array($visit->status, ['Selesai', 'Batal']))
                                <form method="POST" action="{{ route('visits.transition') }}">
                                    @csrf
                                    <input type="hidden" name="visit_id" value="{{ $visit->id }}">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn outline detail-action" style="color:#b42318;border-color:#f6c6c1;">
                                        Batalkan Antrean
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('patients.lookupFromVisit') }}">
                                @csrf
                                <input type="hidden" name="patient_id" value="{{ $visit->patient_id }}">
                                <button type="submit" class="btn outline detail-action">Buka Data Pasien</button>
                            </form>
                            <a href="{{ route('history.index') }}" class="btn outline detail-action">
                                Lihat Riwayat Medis
                            </a>
                        </div>
                    </template>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon" aria-hidden="true">&#128269;</div>
                                <h3>Tidak ada antrean yang cocok</h3>
                                <p>Ubah kata kunci pencarian, pilih poli lain, atau reset filter untuk melihat semua antrean hari ini.</p>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
                                    @if($hasFilter)
                                        <a class="btn outline" href="{{ route('queue.index') }}">Reset Filter</a>
                                    @endif
                                    @if($role === 'resepsionis')
                                        <a class="btn primary" href="{{ route('visits.create') }}">+ Tambah ke Antrean</a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="detailBackdrop" class="detail-backdrop" onclick="closeVisitDetail()"></div>
<aside id="visitDetailSidebar" class="visit-detail-sidebar">
    <div class="detail-sidebar-header">
        <div id="visitDetailContent"></div>
        <button type="button" class="btn outline small detail-close" onclick="closeVisitDetail()">Tutup</button>
    </div>
</aside>

<style>
    .detail-backdrop { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45); z-index: 9998; opacity: 0; visibility: hidden; transition: 0.25s; }
    .detail-backdrop.active { opacity: 1; visibility: visible; }
    .visit-detail-sidebar { position: fixed; top: 0; right: 0; width: 380px; max-width: 92%; height: 100vh; background: #fff; z-index: 9999; padding: 20px; overflow-y: auto; box-shadow: -5px 0 25px rgba(0, 0, 0, 0.15); transform: translateX(100%); transition: transform 0.25s ease; }
    .visit-detail-sidebar.active { transform: translateX(0); }
    .detail-sidebar-header { position: relative; }
    .detail-close { position: absolute; top: 0; right: 0; }
    .detail-patient-header { padding-right: 65px; margin-bottom: 18px; }
    .detail-patient-header h2 { font-size: 19px; margin: 0 0 10px; color: #172c3c; }
    .detail-section { margin-bottom: 20px; }
    .detail-section h3 { font-size: 14px; margin-bottom: 10px; color: #172c3c; }
    .detail-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 9px 0; border-bottom: 1px solid #e5e9ed; font-size: 12px; }
    .detail-row span { color: #617789; flex: 1; }
    .detail-row strong { color: #263b4b; text-align: right; flex: 1; }
    .detail-action { display: block; width: 100%; text-align: center; margin-bottom: 8px; text-decoration: none; box-sizing: border-box; }
    @media (max-width: 600px) { .visit-detail-sidebar { width: 100%; max-width: 100%; } }
</style>

<script data-clarity-mask="true">
    function openVisitDetail(templateId) {
        const template = document.getElementById(templateId);
        if (!template) return;
        document.getElementById('visitDetailContent').innerHTML = template.innerHTML;
        document.getElementById('visitDetailSidebar').classList.add('active');
        document.getElementById('detailBackdrop').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closeVisitDetail() {
        document.getElementById('visitDetailSidebar').classList.remove('active');
        document.getElementById('detailBackdrop').classList.remove('active');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeVisitDetail();
    });
</script>

@endsection
