
@extends('layouts.app')

@section('content')

<style>
    /* Pembungkus halaman */
    .visit-page {
        max-width: 100%;
    }

    .visit-page .breadcrumb {
        margin-bottom: 14px;
    }

    .visit-page .page-title {
        margin-bottom: 20px;
    }

    /* Panel form */
    .visit-form {
        width: 100%;
        box-sizing: border-box;
        padding: 18px 16px;
        border: 1px solid #dce1e5;
        border-radius: 10px;
        background: #fff;
    }

    /* Susunan form */
    .visit-form .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 12px;
    }

    .visit-form .field {
        display: flex;
        flex-direction: column;
        min-width: 0;
        gap: 6px;
    }

    .visit-form .full-field {
        grid-column: 1 / -1;
    }

    /* Label */
    .visit-form .field > label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #344054;
        margin: 0;
    }

    /* Input dan select */
    .visit-form input[type="text"],
    .visit-form select {
        width: 100%;
        height: 38px;
        box-sizing: border-box;
        padding: 8px 12px;
        border: 1px solid #cbd1d7;
        border-radius: 6px;
        background-color: #fff;
        color: #344054;
        font-size: 13px;
    }

    .visit-form input:focus,
    .visit-form select:focus {
        outline: none;
        border-color: #2876a8;
        box-shadow: 0 0 0 2px rgba(40, 118, 168, 0.12);
    }

    /* Checkbox */
    .visit-form .check-list {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        margin-top: 2px;
    }

    .visit-form .check-list label {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 8px;
        width: 100%;
        margin: 0;
        font-size: 12px;
        font-weight: 400;
        color: #344054;
        cursor: pointer;
    }

    .visit-form .check-list input[type="checkbox"] {
        width: 14px;
        height: 14px;
        margin: 0;
        flex-shrink: 0;
    }

    /* Tombol */
    .visit-form .form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
    }

    .visit-form .form-actions .btn {
        min-height: 38px;
        padding: 9px 16px;
        border-radius: 6px;
        font-size: 12px;
        text-decoration: none;
        cursor: pointer;
    }

    .visit-form .field-error {
        color: #dc3545;
        font-size: 11px;
    }

    .visit-form .is-invalid {
        border-color: #dc3545 !important;
    }

    @media (max-width: 600px) {
        .visit-form .form-grid {
            grid-template-columns: 1fr;
        }

        .visit-form .full-field {
            grid-column: auto;
        }
    }
</style>

<div class="visit-page">

    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        &rsaquo; Daftarkan Kunjungan
    </div>

    <div class="page-title">
        <h1>Daftarkan Kunjungan</h1>
        <p>Buat kunjungan untuk pasien terdaftar.</p>
    </div>

    <form
        action="{{ route('visits.store') }}"
        method="POST"
        class="form-panel visit-form"
        data-validate="true">

        @csrf

        <div class="form-grid">

            {{-- Pasien --}}
            <div class="field full-field">
                <label for="patient_id">Pasien</label>

                <select
                    id="patient_id"
                    name="patient_id"
                    class="@error('patient_id') is-invalid @enderror"
                    required>

                    <option value="">Pilih pasien...</option>

                    @foreach ($patients as $patient)
                        <option
                            value="{{ $patient->id }}"
                            {{ (string) old('patient_id', $selected) === (string) $patient->id ? 'selected' : '' }}>

                            {{ $patient->medical_record_number }}
                            &mdash;
                            {{ $patient->name }}
                            &mdash;
                            {{ $patient->nik }}

                        </option>
                    @endforeach
                </select>

                @error('patient_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- Poli dan Dokter digabung --}}
            <div class="field">
                <label for="doctor_choice">Poli</label>

                <select id="doctor_choice" required>
                    <option value="">Pilih poli...</option>

                    @foreach ($departments as $department)
                        @foreach ($department->doctors as $doctor)
                            <option
                                value="{{ $doctor->id }}"
                                data-department="{{ $department->id }}"
                                {{ (string) old('doctor_id') === (string) $doctor->id
                                    && (string) old('department_id') === (string) $department->id
                                    ? 'selected' : '' }}>

                                {{ $department->name }}
                                &mdash;
                                {{ $doctor->name }}

                            </option>
                        @endforeach
                    @endforeach
                </select>

                <input
                    type="hidden"
                    name="department_id"
                    id="department_id"
                    value="{{ old('department_id') }}">

                <input
                    type="hidden"
                    name="doctor_id"
                    id="doctor_id"
                    value="{{ old('doctor_id') }}">

                @error('department_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror

                @error('doctor_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- Jadwal --}}
            <div class="field">
                <label for="schedule">Jadwal</label>

                <select
                    id="schedule"
                    name="schedule"
                    class="@error('schedule') is-invalid @enderror"
                    required>

                    @foreach ([
                        '07:30','07:50','08:00','08:10',
                        '08:25','08:40','08:55','09:10',
                        '09:25','09:40','09:50','10:00',
                        '10:30','11:00','11:30','13:00'
                    ] as $time)

                        <option
                            value="{{ $time }}"
                            {{ old('schedule', '08:00') === $time ? 'selected' : '' }}>

                            {{ $time }}

                        </option>
                    @endforeach
                </select>

                @error('schedule')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- Keluhan --}}
            <div class="field full-field">
                <label for="complaint">Keluhan singkat</label>

                <input
                    id="complaint"
                    type="text"
                    name="complaint"
                    value="{{ old('complaint') }}"
                    placeholder="Mis. batuk 3 hari, demam ringan"
                    class="@error('complaint') is-invalid @enderror">

                @error('complaint')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- Checkbox --}}
            <div class="field full-field check-list">

                <label>
                    <input
                        type="checkbox"
                        name="checked_in"
                        value="1"
                        {{ old('checked_in') ? 'checked' : '' }}>

                    Pasien sudah hadir (langsung check-in)
                </label>

                <label>
                    <input
                        type="checkbox"
                        name="priority"
                        value="1"
                        {{ old('priority') ? 'checked' : '' }}>

                    Prioritas (darurat, lansia, ibu hamil)
                </label>

            </div>

        </div>

        {{-- Tombol --}}
        <div class="form-actions">

            <a
                class="btn outline"
                href="{{ route('queue.index') }}">

                Batal
            </a>

            <button
                class="btn primary"
                type="submit"
                data-loading-text="Mendaftarkan...">

                Daftarkan Kunjungan
            </button>

        </div>

    </form>

</div>

<script data-clarity-mask="true">
    const doctorChoice = document.getElementById('doctor_choice');
    const departmentInput = document.getElementById('department_id');
    const doctorInput = document.getElementById('doctor_id');

    function updateDoctorChoice() {
        const selectedOption =
            doctorChoice.options[doctorChoice.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            departmentInput.value = '';
            doctorInput.value = '';
            return;
        }

        doctorInput.value = selectedOption.value;

        departmentInput.value =
            selectedOption.dataset.department;
    }

    doctorChoice.addEventListener('change', updateDoctorChoice);

    // Mengisi kembali pilihan jika validasi gagal
    updateDoctorChoice();
</script>

@endsection
