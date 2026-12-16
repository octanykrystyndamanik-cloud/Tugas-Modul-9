@extends('layouts.app')

@section('content')
@php
    $ttvMap = $visits->mapWithKeys(function ($v) {
        return [
            $v->id => [
                'id' => $v->id,
                'queue' => 'A-' . str_pad($v->queue_number, 3, '0', STR_PAD_LEFT),
                'name' => $v->patient->name,
                'td' => $v->vitalSign?->blood_pressure ?? '',
                'nadi' => $v->vitalSign?->pulse ?? '',
                'suhu' => $v->vitalSign?->temperature ?? '',
                'bb' => $v->vitalSign?->weight_height ?? '',
            ],
        ];
    });
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Input Tanda Vital</div>
        <h1>Input Tanda Vital (TTV)</h1>
        <p>Catat tekanan darah, nadi, suhu, dan BB/TB sebelum pasien masuk ke ruang dokter.</p>
    </div>
    <div class="head-buttons">
        <a href="{{ route('ttv.index') }}" class="btn outline" data-skeleton-click="#ttvTableWrap">&#8635; Segarkan</a>
    </div>
</div>

<div class="stats-grid" style="margin-top:0;">
    <div class="stat-card">
        <span>Menunggu TTV</span>
        <strong>{{ $waitingCount }}</strong>
        <small>Perlu diukur</small>
    </div>
    <div class="stat-card">
        <span>TTV selesai</span>
        <strong>{{ $doneCount }}</strong>
        <small>Siap ke dokter</small>
    </div>
</div>

<div class="two-column" style="grid-template-columns: minmax(0, 1.25fr) minmax(320px, 1fr);">
    <section class="panel">
        <div class="panel-head">
            <h2>Menunggu Pemeriksaan Awal</h2>
        </div>
        <div id="ttvTableWrap" class="table-wrap">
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
                <tbody data-clarity-mask="true">
                    @forelse($visits as $v)
                        @php
                            $qCode = 'A-' . str_pad($v->queue_number, 3, '0', STR_PAD_LEFT);
                            $badge = $v->status === 'Menunggu TTV' ? 'status-menunggu-ttv' : 'status-siap-diperiksa';
                        @endphp
                        <tr>
                            <td><b>{{ $qCode }}</b></td>
                            <td>
                                <b>{{ $v->patient->name }}</b>
                                @if($v->patient->drug_allergy)
                                    <em class="allergy">&#9888; {{ $v->patient->drug_allergy }}</em>
                                @endif
                                @if($v->vitalSign)
                                    <small>TD {{ $v->vitalSign->blood_pressure }} &middot; Nadi {{ $v->vitalSign->pulse }} &middot; {{ $v->vitalSign->temperature }}&deg;C</small>
                                @endif
                            </td>
                            <td>{{ $v->department->name }}</td>
                            <td><span class="status {{ $badge }}">{{ $v->status }}</span></td>
                            <td>
                                <button type="button" class="btn primary small" onclick="pickTtv({{ $v->id }})">
                                    {{ $v->vitalSign ? 'Ubah TTV' : 'Input TTV' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state" style="padding:24px 12px;">
                                    <h3>Belum ada antrean TTV hari ini</h3>
                                    <p>Pasien akan muncul di sini setelah Resepsionis melakukan check-in di halaman Antrean.</p>
                                    <a href="{{ route('queue.index') }}" class="btn outline small">Lihat Antrean</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Form Input TTV</h2>
        </div>
        <form id="ttvForm" method="POST" action="{{ route('ttv.store') }}" data-validate="true" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="field">
                <label for="ttvPatient">Pasien</label>
                <select id="ttvPatient" name="visit_id" required>
                    <option value="">Pilih pasien...</option>
                    @foreach($visits as $v)
                        <option value="{{ $v->id }}" {{ (string) old('visit_id', $selectedVisitId) === (string) $v->id ? 'selected' : '' }}>
                            A-{{ str_pad($v->queue_number, 3, '0', STR_PAD_LEFT) }} &mdash; {{ $v->patient->name }} ({{ $v->status }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-grid" style="gap:10px;">
                <div class="field">
                    <label for="ttvTd">Tekanan Darah (mmHg)</label>
                    <input type="text" id="ttvTd" name="blood_pressure" value="{{ old('blood_pressure') }}" placeholder="120/80" required>
                </div>
                <div class="field">
                    <label for="ttvNadi">Nadi (/menit)</label>
                    <input type="number" id="ttvNadi" name="pulse" value="{{ old('pulse') }}" min="30" max="220" placeholder="78" required>
                </div>
            </div>
            <div class="form-grid" style="gap:10px;">
                <div class="field">
                    <label for="ttvSuhu">Suhu (&deg;C)</label>
                    <input type="number" step="0.1" id="ttvSuhu" name="temperature" value="{{ old('temperature') }}" min="34" max="43" placeholder="36.8" required>
                </div>
                <div class="field">
                    <label for="ttvBb">Berat / Tinggi</label>
                    <input type="text" id="ttvBb" name="weight_height" value="{{ old('weight_height') }}" placeholder="65 kg / 170 cm" required>
                </div>
            </div>
            <button type="submit" class="btn primary full" id="ttvSaveBtn" data-loading-text="Menyimpan TTV...">
                Simpan TTV &amp; Siap Diperiksa
            </button>
        </form>
    </section>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const ttvData = @json($ttvMap);
    const select = document.getElementById('ttvPatient');
    const tdEl = document.getElementById('ttvTd');
    const nadiEl = document.getElementById('ttvNadi');
    const suhuEl = document.getElementById('ttvSuhu');
    const bbEl = document.getElementById('ttvBb');

    function fillFields(visitId) {
        const item = ttvData[String(visitId)];
        if (!item) return;
        tdEl.value = item.td || '';
        nadiEl.value = item.nadi || '';
        suhuEl.value = item.suhu || '';
        bbEl.value = item.bb || '';
    }

    window.pickTtv = function (visitId) {
        select.value = String(visitId);
        fillFields(visitId);
        tdEl.focus();
    };

    select.addEventListener('change', () => fillFields(select.value));

    if (select.value && !tdEl.value) {
        fillFields(select.value);
    }
});
</script>
@endsection
