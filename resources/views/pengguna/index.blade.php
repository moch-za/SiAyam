@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
<div class="split-layout">
    {{-- Form Tambah Pengguna --}}
    <section class="card">
        <h1 class="card-title">Tambah Pengguna Baru</h1>

        <form method="POST" action="{{ route('pengguna.store') }}">
            @csrf

            <div class="form-group">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="{{ old('nama_lengkap') }}" placeholder="Contoh: Kasir Rizki" required>
            </div>

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control" value="{{ old('username') }}" placeholder="Contoh: kasir_rizki" required>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
            </div>

            <div class="form-group">
                <label for="role" class="form-label">Peran</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                    <option value="pemilik" {{ old('role') === 'pemilik' ? 'selected' : '' }}>Pemilik</option>
                </select>
            </div>

            <div class="form-group">
                <input type="hidden" name="status_aktif" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', '1') ? 'checked' : '' }} style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Status Akun Aktif</span>
                </label>
            </div>

            <button type="submit" class="btn btn-red btn-full">Buat Akun Pengguna</button>
        </form>
    </section>

    {{-- Daftar Pengguna --}}
    <section class="card">
        <h2 class="card-title">Daftar Pengguna Sistem</h2>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $usr)
                        <tr style="{{ $usr->status_aktif ? '' : 'opacity: 0.65; background: #F8FAFC;' }}">
                            <td style="font-weight: 700;">
                                {{ $usr->nama_lengkap }}
                                @if ($usr->id_user === auth()->user()->id_user)
                                    <span class="badge badge-gold">Anda</span>
                                @endif
                            </td>
                            <td><code>{{ $usr->username }}</code></td>
                            <td>
                                @if ($usr->isPemilik())
                                    <span class="badge badge-red">Pemilik</span>
                                @else
                                    <span class="badge badge-blue">Kasir</span>
                                @endif
                            </td>
                            <td>
                                @if ($usr->status_aktif)
                                    <span class="badge badge-green">Aktif</span>
                                @else
                                    <span class="badge badge-pink">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="btn btn-soft edit-user-btn"
                                    style="min-height: 40px; padding: 6px 12px; font-size: 0.82rem;"
                                    data-id="{{ $usr->id_user }}"
                                    data-nama="{{ $usr->nama_lengkap }}"
                                    data-username="{{ $usr->username }}"
                                    data-role="{{ $usr->role }}"
                                    data-aktif="{{ $usr->status_aktif ? '1' : '0' }}"
                                >
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Modal Edit Pengguna --}}
<div class="modal-backdrop" id="editUserModal" role="dialog" aria-modal="true" aria-labelledby="editUserTitle">
    <div class="modal-box">
        <h2 id="editUserTitle" class="card-title">Edit Pengguna</h2>

        <form method="POST" id="editUserForm" action="">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="edit_nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" id="edit_nama_lengkap" name="nama_lengkap" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="edit_username" class="form-label">Username</label>
                <input type="text" id="edit_username" name="username" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="edit_password" class="form-label">Password Baru (Kosongkan jika tidak diubah)</label>
                <input type="password" id="edit_password" name="password" class="form-control" minlength="6" placeholder="Biarkan kosong jika tetap">
            </div>

            <div class="form-group">
                <label for="edit_role" class="form-label">Peran</label>
                <select id="edit_role" name="role" class="form-control" required>
                    <option value="kasir">Kasir</option>
                    <option value="pemilik">Pemilik</option>
                </select>
            </div>

            <div class="form-group">
                <input type="hidden" name="status_aktif" value="0">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" id="edit_user_aktif" name="status_aktif" value="1" style="width: 20px; height: 20px;">
                    <span style="font-weight: 600;">Status Akun Aktif</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-soft" id="closeEditUserBtn">Batal</button>
                <button type="submit" class="btn btn-red">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('editUserModal');
    const form = document.getElementById('editUserForm');
    const baseAction = @json(url('/pengguna'));

    document.querySelectorAll('.edit-user-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            form.action = baseAction + '/' + id;
            document.getElementById('edit_nama_lengkap').value = btn.getAttribute('data-nama');
            document.getElementById('edit_username').value = btn.getAttribute('data-username');
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_role').value = btn.getAttribute('data-role');
            document.getElementById('edit_user_aktif').checked = btn.getAttribute('data-aktif') === '1';
            modal.classList.add('open');
        });
    });

    document.getElementById('closeEditUserBtn').addEventListener('click', function () {
        modal.classList.remove('open');
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) modal.classList.remove('open');
    });
})();
</script>
@endpush
