@extends('layouts.app')

@section('content')

@php
    $role = session('user_role', 'dokter');
    $visitMeta = $visits->mapWithKeys(function ($v) {
        return [
            $v->id => [
                'allergy' => $v->patient->drug_allergy ?? '',
                'complaint' => $v->vitalSign?->complaint ?: ($v->complaint ?? ''),
                'status' => $v->status,
            ],
        ];
    });
@endphp

<div class="page-head">
    <div>
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            &rsaquo; {{ $role === 'perawat' ? 'Anamnesis Awal' : 'Pemeriksaan' }}
        </div>
        <h1>{{ $role === 'perawat' ? 'Anamnesis Awal' : 'Pemeriksaan & E-Resep' }}</h1>
        <p>
            {{ $role === 'perawat'
                ? 'Catat keluhan utama dan konfirmasi alergi pasien sebelum masuk ke dokter.'
                : 'Catat anamnesis, diagnosis ICD, tindakan, dan kirim e-resep ke apotek.' }}
        </p>
    </div>
    <div class="head-buttons">
        <a href="{{ route('queue.index') }}" class="btn outline">Lihat Antrean</a>
    </div>
</div>

@if($visits->isEmpty())
    <section class="panel">
        <div class="empty-state">
            <div class="empty-state-icon">&#128203;</div>
            <h3>Belum ada pasien dalam antrean pemeriksaan</h3>
            <p>
                {{ $role === 'perawat'
                    ? 'Pastikan pasien sudah check-in di halaman Antrean terlebih dahulu.'
                    : 'Pasien akan muncul di sini setelah Perawat menyelesaikan pengukuran TTV.' }}
            </p>
            <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ route('queue.index') }}" class="btn primary">Buka Antrean</a>
                <a href="{{ route('history.index') }}" class="btn outline">Lihat Riwayat Medis</a>
            </div>
        </div>
    </section>
@else
    <section class="panel" style="margin-bottom:18px;">
        <div class="form-grid" style="align-items:end;">
            <div class="field">
                <label for="examPatient">Pilih Pasien</label>
                <select id="examPatient" data-clarity-mask="true">
                    @foreach($visits as $v)
                        @php
                            $qCode = 'A-' . str_pad($v->queue_number, 3, '0', STR_PAD_LEFT);
                            $ttvInfo = $v->vitalSign
                                ? ' · TD ' . ($v->vitalSign->blood_pressure ?: '-') . ' · Suhu ' . ($v->vitalSign->temperature ?: '-') . '°C'
                                : '';
                            $alInfo = $v->patient->drug_allergy ? ' · Alergi ' . $v->patient->drug_allergy : '';
                        @endphp
                        <option value="{{ $v->id }}" {{ (string) old('visit_id', $selectedVisitId) === (string) $v->id ? 'selected' : '' }}>
                            {{ $qCode }} &mdash; {{ $v->patient->name }} ({{ $v->status }}{{ $ttvInfo }}{{ $alInfo }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="examAllergyWarn" class="warning-box" data-clarity-mask="true" style="margin:0;display:none;">
                &#9888; <strong>Alergi Obat: <span id="examAllergyName"></span></strong>
                &mdash; pastikan obat yang diresepkan aman bagi pasien.
            </div>
        </div>
    </section>

    <section class="panel">
        <form id="examForm" method="POST" action="{{ route('exam.store') }}" data-validate="true" style="display:flex;flex-direction:column;gap:14px;">
            @csrf
            <input type="hidden" name="visit_id" id="examVisitId" value="{{ old('visit_id', $selectedVisitId) }}">

            <div class="field">
                <label for="examComplaint">Keluhan Utama (wajib)</label>
                <textarea id="examComplaint" name="keluhan" rows="2" placeholder="Contoh: Nyeri menelan 3 hari, demam ringan..." required>{{ old('keluhan') }}</textarea>
            </div>

            @if($role === 'perawat')
                <div class="field">
                    <label>Riwayat Penyakit Dahulu</label>
                    <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:13px;">
                        @foreach(['Hipertensi', 'Diabetes', 'Asma', 'Jantung'] as $item)
                            <label>
                                <input type="checkbox" name="riwayat_penyakit[]" value="{{ $item }}"> {{ $item }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <label style="font-size:13px;">
                    <input type="checkbox" id="confirmAllergy" name="confirm_allergy" value="1" required>
                    Alergi obat sudah dikonfirmasi ulang ke pasien
                </label>

                <div class="form-actions">
                    <a href="{{ route('ttv.index') }}" class="btn outline">Ke Input TTV</a>
                    <button type="submit" class="btn primary" data-loading-text="Menyimpan...">Simpan Anamnesis</button>
                </div>
            @else
                <div class="field">
                    <label for="examPhysical">Pemeriksaan Fisik</label>
                    <textarea id="examPhysical" name="pemeriksaan_fisik" rows="2" placeholder="Contoh: Faring hiperemis, tonsil T1-T1...">{{ old('pemeriksaan_fisik') }}</textarea>
                </div>

                <div class="form-grid" style="gap:12px;">
                    <div class="field">
                        <label for="examIcd">Diagnosis Utama / ICD (wajib)</label>
                        <input type="text" id="examIcd" name="diagnosis" value="{{ old('diagnosis') }}" list="icdList" placeholder="Ketik kode atau nama diagnosis..." required>
                        <datalist id="icdList">
                            <option value="J02.9 — Faringitis akut">
                            <option value="J06.9 — ISPA, tidak spesifik">
                            <option value="I10 — Hipertensi esensial">
                            <option value="K29.7 — Gastritis">
                            <option value="R50.9 — Demam">
                        </datalist>
                    </div>

                    <div class="field">
                        <label for="examAction">Tindakan / Edukasi</label>
                        <input type="text" id="examAction" name="tindakan" value="{{ old('tindakan') }}" placeholder="Contoh: Edukasi istirahat cukup, perbanyak minum">
                    </div>
                </div>

                <div style="padding:12px 14px;background:#f7fbfe;border:1px solid #d6e1ea;border-radius:8px;display:flex;flex-direction:column;gap:10px;">
                    <b style="font-size:13px;color:#12283b;">E-Resep ke Apotek (opsional)</b>
                    <div class="form-grid" style="grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,0.8fr);gap:10px;">
                        <div class="field">
                            <label for="rxMedSelect">Pilih Obat dari Stok Farmasi</label>
                            <select id="rxMedSelect" name="rx_medicine_id">
                                <option value="">-- Tidak pilih obat cepat --</option>
                                @foreach($medicines as $med)
                                    <option value="{{ $med->id }}" {{ (string) old('rx_medicine_id') === (string) $med->id ? 'selected' : '' }}>
                                        {{ $med->name }} (stok: {{ $med->stock }} {{ $med->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="rxRule">Aturan Pakai</label>
                            <input type="text" id="rxRule" name="rx_rule" value="{{ old('rx_rule', '3x/hari') }}" placeholder="3x/hari">
                        </div>
                        <div class="field">
                            <label for="rxQty">Jumlah</label>
                            <input type="number" id="rxQty" name="rx_qty" value="{{ old('rx_qty', 10) }}" min="1" max="500">
                        </div>
                    </div>

                    <div class="field">
                        <label for="examRx">Catatan / Tambahan Obat Lainnya</label>
                        <input type="text" id="examRx" name="resep" value="{{ old('resep') }}" placeholder="Contoh: Paracetamol 500 mg (3x1, 10 tab), Cetirizine 10 mg (1x1, 5 tab)">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ route('history.index') }}" class="btn outline">Lihat Riwayat Medis</a>
                    <button type="submit" class="btn primary" data-loading-text="Menyimpan Rekam Medis...">
                        Simpan Rekam Medis &amp; Kirim Resep
                    </button>
                </div>
            @endif
        </form>
    </section>

    <script data-clarity-mask="true">
    document.addEventListener('DOMContentLoaded', function () {
        const meta = @json($visitMeta);
        const sel = document.getElementById('examPatient');
        const hiddenId = document.getElementById('examVisitId');
        const warn = document.getElementById('examAllergyWarn');
        const warnName = document.getElementById('examAllergyName');
        const complaintEl = document.getElementById('examComplaint');

        function syncSelectedPatient(overwriteComplaint) {
            const id = sel.value;
            hiddenId.value = id;
            const info = meta[String(id)] || {};

            if (info.allergy) {
                warnName.textContent = info.allergy;
                warn.style.display = 'block';
            } else {
                warn.style.display = 'none';
            }

            if (overwriteComplaint || !complaintEl.value.trim()) {
                complaintEl.value = info.complaint || '';
            }
        }

        syncSelectedPatient(false);
        sel.addEventListener('change', () => syncSelectedPatient(true));
    });
    </script>
@endif

@endsection
