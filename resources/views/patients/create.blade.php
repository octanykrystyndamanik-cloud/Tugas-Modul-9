@extends('layouts.app')

@section('content')
<div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; <a href="{{ route('patients.index') }}">Data Pasien</a> &rsaquo; Pasien Baru</div>
<div class="page-title">
    <h1>Daftarkan Pasien Baru</h1>
    <p>Isi data identitas pasien sesuai KTP.</p>
</div>

<form action="{{ route('patients.store') }}" method="POST" class="form-panel" data-validate="true">
    @csrf
    <div class="form-grid">
        <div class="field">
            <label for="nik">NIK (16 digit)</label>
            <input
                id="nik"
                type="text"
                name="nik"
                value="{{ old('nik') }}"
                maxlength="16"
                inputmode="numeric"
                data-rule="nik"
                placeholder="Contoh: 3507012345678901"
                class="@error('nik') is-invalid @enderror"
                required>
            @error('nik')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="name">Nama lengkap</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                placeholder="Nama sesuai KTP"
                class="@error('name') is-invalid @enderror"
                required>
            @error('name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="age">Usia (tahun)</label>
            <input
                id="age"
                type="number"
                name="age"
                value="{{ old('age') }}"
                min="0"
                max="120"
                placeholder="Contoh: 28"
                class="@error('age') is-invalid @enderror"
                required>
            @error('age')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="gender">Jenis kelamin</label>
            <select id="gender" name="gender" class="@error('gender') is-invalid @enderror" required>
                <option value="">Pilih jenis kelamin</option>
                <option value="Laki-laki" {{ old('gender') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                <option value="Perempuan" {{ old('gender') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
            </select>
            @error('gender')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="blood_type">Golongan darah</label>
            <select id="blood_type" name="blood_type" class="@error('blood_type') is-invalid @enderror">
                <option value="">Pilih (opsional)</option>
                @foreach(['A', 'B', 'AB', 'O'] as $bt)
                    <option value="{{ $bt }}" {{ old('blood_type') === $bt ? 'selected' : '' }}>{{ $bt }}</option>
                @endforeach
            </select>
            @error('blood_type')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="phone">Nomor HP</label>
            <input
                id="phone"
                type="tel"
                name="phone"
                value="{{ old('phone') }}"
                data-rule="phone"
                placeholder="08xxxxxxxxxx"
                class="@error('phone') is-invalid @enderror">
            @error('phone')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field full-field">
            <label for="address">Alamat</label>
            <textarea
                id="address"
                name="address"
                rows="3"
                placeholder="Alamat lengkap (jalan, kelurahan, kota)"
                class="@error('address') is-invalid @enderror">{{ old('address') }}</textarea>
            @error('address')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="guarantor">Penjamin</label>
            <select id="guarantor" name="guarantor" class="@error('guarantor') is-invalid @enderror" required>
                @foreach(['Umum', 'BPJS', 'Asuransi'] as $g)
                    <option value="{{ $g }}" {{ old('guarantor', 'Umum') === $g ? 'selected' : '' }}>{{ $g }}</option>
                @endforeach
            </select>
            @error('guarantor')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="drug_allergy">Alergi obat</label>
            <input
                id="drug_allergy"
                type="text"
                name="drug_allergy"
                value="{{ old('drug_allergy') }}"
                placeholder="Kosongkan jika tidak ada"
                class="@error('drug_allergy') is-invalid @enderror">
            @error('drug_allergy')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field full-field">
            <label for="emergency_contact">Kontak darurat</label>
            <input
                id="emergency_contact"
                type="text"
                name="emergency_contact"
                value="{{ old('emergency_contact') }}"
                placeholder="Nama &middot; 08xxxxxxxxxx"
                class="@error('emergency_contact') is-invalid @enderror">
            @error('emergency_contact')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="form-actions">
        <a class="btn outline" href="{{ route('patients.index') }}">Batal</a>
        <button class="btn outline" type="submit" name="create_visit" value="1" data-loading-text="Menyimpan...">
            Simpan dan Buat Kunjungan
        </button>
        <button class="btn primary" type="submit" data-loading-text="Menyimpan...">
            Simpan
        </button>
    </div>
</form>
@endsection