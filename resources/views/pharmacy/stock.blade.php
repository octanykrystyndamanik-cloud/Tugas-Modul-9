@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a> &rsaquo; Stok Obat</div>
        <h1>Stok Obat</h1>
        <p>Pantau ketersediaan obat farmasi dan perbarui stok saat barang masuk.</p>
    </div>
    <div class="head-buttons">
        <a href="{{ route('rx.index') }}" class="btn outline">Lihat E-Resep</a>
    </div>
</div>

<div class="two-column" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, 1fr);">
    <section class="panel">
        <div class="filter-bar" style="flex-wrap:wrap;">
            <input type="search" id="stockSearch" placeholder="Cari nama obat..." style="max-width:none;flex:1;min-width:160px;">
            <select id="stockFilter" style="width:160px;">
                <option value="Semua">Semua Status</option>
                <option value="Menipis">Menipis</option>
                <option value="Aman">Aman</option>
            </select>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="stockBody">
                    @foreach($medicines as $med)
                        @php $isLow = $med->stock <= $med->min_stock; @endphp
                        <tr data-status="{{ $isLow ? 'Menipis' : 'Aman' }}">
                            <td><b>{{ $med->name }}</b></td>
                            <td>{{ $med->stock }} {{ $med->unit }}</td>
                            <td>{{ $med->min_stock }} {{ $med->unit }}</td>
                            <td>
                                @if($isLow)
                                    <span class="status status-batal">Menipis</span>
                                @else
                                    <span class="status status-selesai">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div style="display:flex;flex-direction:column;gap:16px;">
       
        <section class="panel">
            <div class="panel-head">
                <h2>Tambah Stok Obat</h2>
            </div>

            <form method="POST" action="{{ route('stock.restock') }}" data-validate="true" style="display:flex;flex-direction:column;gap:12px;">
                @csrf

                <div class="field">
                    <label for="stockSelect">Pilih Obat</label>
                    <select id="stockSelect" name="medicine_id" required>
                        @foreach($medicines as $med)
                            <option value="{{ $med->id }}">
                                {{ $med->name }} (sisa {{ $med->stock }} {{ $med->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="stockQty">Jumlah Tambah</label>
                    <input
                        type="number"
                        id="stockQty"
                        name="qty"
                        min="1"
                        max="10000"
                        placeholder="Mis. 50"
                        required
                    >
                </div>

                <!-- Tanggal Kedaluwarsa -->
                <div class="field">
                    <label for="expiryDate">Tanggal Kedaluwarsa (EXP)</label>
                    <input
                        type="date"
                        id="expiryDate"
                        name="expiry_date"
                        min="{{ now()->toDateString() }}"
                        required
                    >
                </div>

                <button type="submit" class="btn primary full" data-loading-text="Memperbarui Stok...">
                    + Tambah Stok
                </button>
            </form>
        </section>


        <section class="panel">
            <div class="panel-head">
                <h2>Tambah Jenis Obat Baru</h2>
            </div>
            <form method="POST" action="{{ route('stock.store') }}" data-validate="true" style="display:flex;flex-direction:column;gap:12px;">
                @csrf
                <div class="field">
                    <label for="newMedName">Nama Obat</label>
                    <input type="text" id="newMedName" name="name" placeholder="Mis. Ibuprofen 400 mg" required>
                </div>
                <div class="form-grid" style="gap:10px;">
                    <div class="field">
                        <label for="newMedUnit">Satuan</label>
                        <input type="text" id="newMedUnit" name="unit" value="tab" placeholder="tab / btl" required>
                    </div>
                    <div class="field">
                        <label for="newMedStock">Stok Awal</label>
                        <input type="number" id="newMedStock" name="stock" min="0" value="50" required>
                    </div>
                </div>
                <div class="field">
                    <label for="newMedMin">Batas Minimum</label>
                    <input type="number" id="newMedMin" name="min_stock" min="1" value="20" required>
                </div>
                <button type="submit" class="btn outline full" data-loading-text="Menyimpan Obat...">
                    Simpan Obat Baru
                </button>
            </form>
        </section>
    </div>
</div>

<script data-clarity-mask="true">
document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('stockSearch');
    const filter = document.getElementById('stockFilter');
    const rows = Array.from(document.querySelectorAll('#stockBody tr'));

    function applyFilter() {
        const q = search.value.trim().toLowerCase();
        const st = filter.value;
        rows.forEach(tr => {
            const matchQ = !q || tr.cells[0].textContent.trim().toLowerCase().includes(q);
            const matchS = st === 'Semua' || tr.dataset.status === st;
            tr.style.display = (matchQ && matchS) ? '' : 'none';
        });
    }

    search.addEventListener('input', applyFilter);
    filter.addEventListener('change', applyFilter);
});
</script>
@endsection
