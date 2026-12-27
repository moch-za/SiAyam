@extends('layouts.app')

@section('title', 'Kelola Menu')

@section('content')
<div class="split-layout">
    {{-- Form Tambah Menu --}}
    <section class="card">
        <h1 class="card-title">Tambah Menu Baru</h1>
        <div class="role-info-box" style="margin-bottom: 16px;">
            <strong>Catatan Integritas Harga &amp; Data</strong>
            <div>Menu tidak pernah dihapus (hanya dinonaktifkan). Mengubah harga menu tidak memengaruhi nota transaksi lama.</div>
        </div>

        <form method="POST" action="{{ route('menu.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="nama_menu" class="form-label">Nama Menu</label>
                <input type="text" id="nama_menu" name="nama_menu" class="form-control" value="{{ old('nama_menu') }}" placeholder="Contoh: Nasi Ayam Madu" required>
            </div>

            <div class="form-group">
                <label for="foto_menu" class="form-label">Foto Menu (opsional)</label>
                <input type="file" id="foto_menu" name="foto_menu" class="form-control" accept="image/jpeg,image/png,image/webp">
                <small style="color: var(--text-subtle);">JPG, PNG, atau WEBP, maksimal 2 MB.</small>
            </div>

            <div class="form-group">
                <label for="kategori" class="form-label">Kategori</label>
                <select id="kategori" name="kategori" class="form-control" required>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" {{ old('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="harga" class="form-label">Harga (Rp)</label>
                <input type="number" id="harga" name="harga" class="form-control" min="500" step="500" value="{{ old('harga') }}" placeholder="15000" required>
            </div>

            <div class="form-group">
                <input type="hidden" name="punya_varian_sambal" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="punya_varian_sambal" value="1" {{ old('punya_varian_sambal') ? 'checked' : '' }} style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Punya Varian Sambal (Merah / Hijau)</span>
                </label>
            </div>

            <div class="form-group">
                <input type="hidden" name="status_aktif" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', '1') ? 'checked' : '' }} style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Langsung Aktif di Kasir</span>
                </label>
            </div>

            <button type="submit" class="btn btn-red btn-full">Simpan Menu Baru</button>
        </form>
    </section>

    {{-- Daftar Menu --}}
    <section class="card">
        <h2 class="card-title">Daftar Menu Warung</h2>

        <form method="GET" action="{{ route('menu.index') }}" class="filter-bar">
            <div style="flex: 1; min-width: 180px;">
                <label for="searchMenu" class="form-label">Cari Menu</label>
                <input type="search" id="searchMenu" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="Nama menu...">
            </div>

            <div style="min-width: 140px;">
                <label for="filterKategori" class="form-label">Kategori</label>
                <select id="filterKategori" name="kategori" class="form-control">
                    <option value="Semua">Semua</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" {{ $filters['kategori'] === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>

            <div style="min-width: 130px;">
                <label for="filterStatus" class="form-label">Status</label>
                <select id="filterStatus" name="status" class="form-control">
                    <option value="semua" {{ $filters['status'] === 'semua' ? 'selected' : '' }}>Semua</option>
                    <option value="aktif" {{ $filters['status'] === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $filters['status'] === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-red">Filter</button>
                <a href="{{ route('menu.index') }}" class="btn btn-soft">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th class="text-right">Harga</th>
                        <th>Varian Sambal</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menus as $menu)
                        <tr style="{{ $menu->status_aktif ? '' : 'opacity: 0.65; background: #F8FAFC;' }}">
                            <td style="font-weight: 700;">{{ $menu->nama_menu }}</td>
                            <td><span class="badge badge-slate">{{ $menu->kategori }}</span></td>
                            <td class="text-right" style="font-weight: 700;">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                            <td>{{ $menu->punya_varian_sambal ? 'Merah / Hijau' : 'Tidak ada' }}</td>
                            <td>
                                @if ($menu->status_aktif)
                                    <span class="badge badge-green">Aktif</span>
                                @else
                                    <span class="badge badge-pink">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div style="display: inline-flex; gap: 6px;">
                                    <button
                                        type="button"
                                        class="btn btn-soft edit-menu-btn"
                                        style="min-height: 40px; padding: 6px 12px; font-size: 0.82rem;"
                                        data-id="{{ $menu->id_menu }}"
                                        data-nama="{{ $menu->nama_menu }}"
                                        data-kategori="{{ $menu->kategori }}"
                                        data-harga="{{ $menu->harga }}"
                                        data-foto="{{ $menu->foto_menu ? Storage::url($menu->foto_menu) : '' }}"
                                        data-sambal="{{ $menu->punya_varian_sambal ? '1' : '0' }}"
                                        data-aktif="{{ $menu->status_aktif ? '1' : '0' }}"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('menu.toggle', $menu->id_menu) }}" style="margin: 0;">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="btn {{ $menu->status_aktif ? 'btn-outline-red' : 'btn-green' }}"
                                            style="min-height: 40px; padding: 6px 12px; font-size: 0.82rem;"
                                        >
                                            {{ $menu->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-subtle);">
                                Belum ada data menu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Modal Edit Menu --}}
<div class="modal-backdrop" id="editMenuModal" role="dialog" aria-modal="true" aria-labelledby="editMenuTitle">
    <div class="modal-box">
        <h2 id="editMenuTitle" class="card-title">Edit Menu</h2>

        <form method="POST" id="editMenuForm" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="edit_nama_menu" class="form-label">Nama Menu</label>
                <input type="text" id="edit_nama_menu" name="nama_menu" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="edit_kategori" class="form-label">Kategori</label>
                <select id="edit_kategori" name="kategori" class="form-control" required>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="edit_harga" class="form-label">Harga (Rp)</label>
                <input type="number" id="edit_harga" name="harga" class="form-control" min="500" step="500" required>
            </div>

            <div class="form-group">
                <label for="edit_foto_menu" class="form-label">Foto Menu (opsional)</label>
                <img id="editMenuPhotoPreview" class="menu-photo-preview" alt="Foto menu saat ini" hidden>
                <input type="file" id="edit_foto_menu" name="foto_menu" class="form-control" accept="image/jpeg,image/png,image/webp">
                <small style="color: var(--text-subtle);">Unggah foto baru untuk mengganti foto saat ini. Maksimal 2 MB.</small>
            </div>

            <div class="form-group">
                <input type="hidden" name="punya_varian_sambal" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="edit_sambal" name="punya_varian_sambal" value="1" style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Punya Varian Sambal (Merah / Hijau)</span>
                </label>
            </div>

            <div class="form-group">
                <input type="hidden" name="status_aktif" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="edit_aktif" name="status_aktif" value="1" style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Menu Aktif</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-soft" id="closeEditMenuBtn">Batal</button>
                <button type="submit" class="btn btn-red">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('editMenuModal');
    const form = document.getElementById('editMenuForm');
    const baseAction = @json(url('/menu'));

    document.querySelectorAll('.edit-menu-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            form.action = baseAction + '/' + id;
            document.getElementById('edit_nama_menu').value = btn.getAttribute('data-nama');
            document.getElementById('edit_kategori').value = btn.getAttribute('data-kategori');
            document.getElementById('edit_harga').value = btn.getAttribute('data-harga');
            const photoPreview = document.getElementById('editMenuPhotoPreview');
            const photoUrl = btn.getAttribute('data-foto');
            photoPreview.src = photoUrl;
            photoPreview.hidden = !photoUrl;
            document.getElementById('edit_foto_menu').value = '';
            document.getElementById('edit_sambal').checked = btn.getAttribute('data-sambal') === '1';
            document.getElementById('edit_aktif').checked = btn.getAttribute('data-aktif') === '1';
            modal.classList.add('open');
        });
    });

    document.getElementById('closeEditMenuBtn').addEventListener('click', function () {
        modal.classList.remove('open');
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) modal.classList.remove('open');
    });
})();
</script>
@endpush
