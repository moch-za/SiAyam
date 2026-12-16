@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<section class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
        <div>
            <h1 class="card-title" style="margin: 0;">Riwayat Transaksi</h1>
            <div style="font-size: 0.85rem; color: var(--text-subtle);">
                {{ auth()->user()->isPemilik() ? 'Pemilik dapat membatalkan transaksi selesai dengan catatan koreksi wajib.' : 'Mode lihat saja untuk kasir. Hubungi pemilik jika ada koreksi transaksi.' }}
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('riwayat.index') }}" class="filter-bar">
        <div style="flex: 2; min-width: 220px;">
            <label for="search" class="form-label">Cari No. Transaksi / Kasir / Menu</label>
            <input type="search" id="search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="TRX-..., nama kasir, menu...">
        </div>

        <div style="min-width: 140px;">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">Semua Status</option>
                <option value="selesai" {{ ($filters['status'] ?? '') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ ($filters['status'] ?? '') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <div style="min-width: 130px;">
            <label for="metode" class="form-label">Metode</label>
            <select id="metode" name="metode" class="form-control">
                <option value="">Semua Metode</option>
                <option value="cash" {{ ($filters['metode'] ?? '') === 'cash' ? 'selected' : '' }}>Cash</option>
                <option value="qris" {{ ($filters['metode'] ?? '') === 'qris' ? 'selected' : '' }}>QRIS</option>
            </select>
        </div>

        <div style="min-width: 150px;">
            <label for="tanggal_dari" class="form-label">Dari Tanggal</label>
            <input type="date" id="tanggal_dari" name="tanggal_dari" class="form-control" value="{{ $filters['tanggal_dari'] ?? '' }}">
        </div>

        <div style="min-width: 150px;">
            <label for="tanggal_sampai" class="form-label">Sampai Tanggal</label>
            <input type="date" id="tanggal_sampai" name="tanggal_sampai" class="form-control" value="{{ $filters['tanggal_sampai'] ?? '' }}">
        </div>

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-red">Terapkan</button>
            <a href="{{ route('riwayat.index') }}" class="btn btn-soft">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Waktu &amp; Kasir</th>
                    <th>Pesanan</th>
                    <th>Layanan &amp; Metode</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $trx)
                    <tr class="{{ $trx->isDibatalkan() ? 'row-cancelled' : '' }}">
                        <td>
                            <div style="font-weight: 700;">{{ $trx->no_transaksi }}</div>
                        </td>
                        <td>
                            <div>{{ $trx->waktu_transaksi->format('d/m/Y H:i') }}</div>
                            <div style="font-size: 0.8rem; color: var(--text-subtle);">{{ $trx->user?->nama_lengkap ?? '-' }}</div>
                        </td>
                        <td>
                            @foreach ($trx->details as $detail)
                                <div style="font-size: 0.85rem;">
                                    {{ $detail->jumlah }}x {{ $detail->menu?->nama_menu ?? 'Menu' }}
                                    @if ($detail->varian_sambal !== 'tidak_ada')
                                        <span style="color: var(--text-subtle);">({{ $detail->labelVarian() }})</span>
                                    @endif
                                </div>
                            @endforeach
                            @if ($trx->isDibatalkan() && $trx->catatan_koreksi)
                                <div style="margin-top: 6px; font-size: 0.82rem; color: var(--pink-cancel-text); font-weight: 600;">
                                    Alasan batal: {{ $trx->catatan_koreksi }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-slate">{{ $trx->jenis_layanan === 'dine_in' ? 'Dine-In' : 'Takeaway' }}</span>
                            @if ($trx->metode_bayar === 'cash')
                                <span class="badge badge-green">Cash</span>
                            @else
                                <span class="badge badge-blue">QRIS</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <span class="{{ $trx->isDibatalkan() ? 'amount-cancelled' : '' }}" style="font-weight: 800;">
                                Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}
                            </span>
                        </td>
                        <td>
                            @if ($trx->isDibatalkan())
                                <span class="badge badge-pink">Dibatalkan</span>
                            @else
                                <span class="badge badge-green">Selesai</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                                <a href="{{ route('kasir.nota', $trx->id_transaksi) }}" class="btn btn-soft" style="min-height: 40px; padding: 6px 12px; font-size: 0.82rem;">
                                    Lihat Nota
                                </a>
                                @if (auth()->user()->isPemilik() && ! $trx->isDibatalkan())
                                    <button
                                        type="button"
                                        class="btn btn-outline-red open-cancel-btn"
                                        style="min-height: 40px; padding: 6px 12px; font-size: 0.82rem;"
                                        data-id="{{ $trx->id_transaksi }}"
                                        data-no="{{ $trx->no_transaksi }}"
                                        data-total="Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}"
                                    >
                                        Batalkan
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-subtle);">
                            Belum ada transaksi sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $transactions->links() }}
    </div>
</section>

@if (auth()->user()->isPemilik())
    <div class="modal-backdrop" id="cancelModal" role="dialog" aria-modal="true" aria-labelledby="cancelModalTitle">
        <div class="modal-box">
            <h2 id="cancelModalTitle" class="card-title">Batalkan Transaksi</h2>
            <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0;">
                Transaksi <strong id="cancelNoText"></strong> (<strong id="cancelTotalText"></strong>) tidak akan dihapus, tetapi diubah ke status <strong>Dibatalkan</strong> dan tidak dihitung dalam omzet.
            </p>

            <form method="POST" id="cancelForm" action="">
                @csrf
                <div class="form-group">
                    <label for="catatan_koreksi" class="form-label">Catatan Alasan Pembatalan (Wajib)</label>
                    <textarea
                        id="catatan_koreksi"
                        name="catatan_koreksi"
                        class="form-control"
                        placeholder="Contoh: Salah input jumlah porsi oleh kasir / pelanggan membatalkan pesanan"
                        required
                        minlength="5"
                    ></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-soft" id="closeCancelModalBtn">Tutup</button>
                    <button type="submit" class="btn btn-red">Konfirmasi Pembatalan</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@if (auth()->user()->isPemilik())
    @push('scripts')
    <script>
    (function () {
        const modal = document.getElementById('cancelModal');
        const form = document.getElementById('cancelForm');
        const noText = document.getElementById('cancelNoText');
        const totalText = document.getElementById('cancelTotalText');
        const closeBtn = document.getElementById('closeCancelModalBtn');
        const baseAction = @json(url('/riwayat'));

        document.querySelectorAll('.open-cancel-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-id');
                form.action = baseAction + '/' + id + '/batal';
                noText.textContent = btn.getAttribute('data-no');
                totalText.textContent = btn.getAttribute('data-total');
                modal.classList.add('open');
            });
        });

        closeBtn.addEventListener('click', function () {
            modal.classList.remove('open');
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.classList.remove('open');
        });
    })();
    </script>
    @endpush
@endif
