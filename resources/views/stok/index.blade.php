@extends('layouts.app')

@section('title', 'Stok Periodik')

@section('content')
<div class="split-layout">
    {{-- Form Catat Stok --}}
    <section class="card">
        <h1 class="card-title">Catat Stok Bahan</h1>
        <div class="role-info-box" style="margin-bottom: 16px;">
            <strong>Pencatatan Periodik Manual</strong>
            <div>Catat pembelian bahan atau hasil stock fisik harian/mingguan. Transaksi kasir tidak mengurangi stok secara otomatis.</div>
        </div>

        <form method="POST" action="{{ route('stok.store') }}">
            @csrf

            <div class="form-group">
                <label for="tanggal_catat" class="form-label">Tanggal Catat</label>
                <input
                    type="date"
                    id="tanggal_catat"
                    name="tanggal_catat"
                    class="form-control"
                    value="{{ old('tanggal_catat', now()->format('Y-m-d')) }}"
                    required
                >
            </div>

            <div class="form-group">
                <label for="nama_bahan" class="form-label">Nama Bahan</label>
                <input
                    type="text"
                    id="nama_bahan"
                    name="nama_bahan"
                    class="form-control"
                    value="{{ old('nama_bahan') }}"
                    placeholder="Contoh: Ayam Potong, Beras, Cabai Merah"
                    required
                >
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label for="jumlah_stok" class="form-label">Jumlah Stok</label>
                    <input
                        type="number"
                        id="jumlah_stok"
                        name="jumlah_stok"
                        class="form-control"
                        step="0.01"
                        min="0.01"
                        value="{{ old('jumlah_stok') }}"
                        placeholder="0.00"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="satuan" class="form-label">Satuan</label>
                    <input
                        type="text"
                        id="satuan"
                        name="satuan"
                        class="form-control"
                        value="{{ old('satuan') }}"
                        placeholder="kg / ekor / ikat"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="jenis_aktivitas" class="form-label">Jenis Aktivitas</label>
                <select id="jenis_aktivitas" name="jenis_aktivitas" class="form-control" required>
                    <option value="pembelian" {{ old('jenis_aktivitas') === 'pembelian' ? 'selected' : '' }}>Pembelian Bahan</option>
                    <option value="stock_opname" {{ old('jenis_aktivitas') === 'stock_opname' ? 'selected' : '' }}>Stock Fisik (Pengecekan)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    class="form-control"
                    placeholder="Catatan pemasok, kondisi bahan, atau selisih stock fisik"
                >{{ old('keterangan') }}</textarea>
            </div>

            <button type="submit" class="btn btn-red btn-full">
                Simpan Catatan Stok
            </button>
        </form>
    </section>

    {{-- Daftar Riwayat Stok --}}
    <section class="card">
        <h2 class="card-title">Riwayat Stok Periodik</h2>

        <form method="GET" action="{{ route('stok.index') }}" class="filter-bar">
            <div style="flex: 1; min-width: 180px;">
                <label for="filterSearch" class="form-label">Cari Bahan / Keterangan</label>
                <input type="search" id="filterSearch" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nama bahan...">
            </div>

            <div style="min-width: 150px;">
                <label for="filterAktivitas" class="form-label">Aktivitas</label>
                <select id="filterAktivitas" name="jenis_aktivitas" class="form-control">
                    <option value="">Semua</option>
                    <option value="pembelian" {{ ($filters['jenis_aktivitas'] ?? '') === 'pembelian' ? 'selected' : '' }}>Pembelian</option>
                    <option value="stock_opname" {{ ($filters['jenis_aktivitas'] ?? '') === 'stock_opname' ? 'selected' : '' }}>Stock Fisik</option>
                </select>
            </div>

            <div style="min-width: 150px;">
                <label for="filterTanggal" class="form-label">Tanggal</label>
                <input type="date" id="filterTanggal" name="tanggal" class="form-control" value="{{ $filters['tanggal'] ?? '' }}">
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-red">Filter</button>
                <a href="{{ route('stok.index') }}" class="btn btn-soft">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Bahan</th>
                        <th class="text-right">Jumlah</th>
                        <th>Aktivitas</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td style="white-space: nowrap;">{{ $row->tanggal_catat->format('d/m/Y') }}</td>
                            <td style="font-weight: 700;">{{ $row->nama_bahan }}</td>
                            <td class="text-right" style="white-space: nowrap; font-weight: 700;">
                                {{ rtrim(rtrim(number_format((float) $row->jumlah_stok, 2, ',', '.'), '0'), ',') }} {{ $row->satuan }}
                            </td>
                            <td>
                                @if ($row->jenis_aktivitas === 'pembelian')
                                    <span class="badge badge-green">Pembelian</span>
                                @else
                                    <span class="badge badge-gold">Stock Fisik</span>
                                @endif
                            </td>
                            <td>{{ $row->user?->nama_lengkap ?? '-' }}</td>
                            <td style="color: var(--text-muted);">{{ $row->keterangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-subtle);">
                                Belum ada catatan stok periodik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            {{ $records->links() }}
        </div>
    </section>
</div>
@endsection
