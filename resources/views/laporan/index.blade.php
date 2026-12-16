@extends('layouts.app')

@section('title', $report['mode'] === 'harian' ? 'Closing Harian' : 'Laporan Bulanan')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;" class="no-print">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <div class="pill-group">
            <a href="{{ route('laporan.harian') }}" class="pill {{ $report['mode'] === 'harian' ? 'active' : '' }}">
                Laporan Harian
            </a>
            @if (auth()->user()->isPemilik())
                <a href="{{ route('laporan.bulanan') }}" class="pill {{ $report['mode'] === 'bulanan' ? 'active' : '' }}">
                    Laporan Bulanan
                </a>
            @endif
        </div>
        <span style="font-weight: 700; font-size: 1.05rem; color: var(--text-main);">
            {{ $report['label_periode'] }}
        </span>
    </div>

    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        @if ($report['mode'] === 'harian')
            <form method="GET" action="{{ route('laporan.harian') }}" style="display: flex; gap: 8px; align-items: center;">
                <input type="date" name="tanggal" class="form-control" value="{{ $report['tanggal'] }}" style="width: auto;">
                <button type="submit" class="btn btn-soft">Lihat Tanggal</button>
            </form>
        @else
            <form method="GET" action="{{ route('laporan.bulanan') }}" style="display: flex; gap: 8px; align-items: center;">
                <select name="bulan" class="form-control" style="width: auto;">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $report['bulan'] === $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
                <select name="tahun" class="form-control" style="width: auto;">
                    @for ($y = now()->year - 2; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}" {{ $report['tahun'] === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit" class="btn btn-soft">Lihat Bulan</button>
            </form>
        @endif

        <button type="button" onclick="window.print()" class="btn btn-green">
            Tutup Buku &amp; Cetak Closing
        </button>
    </div>
</div>

{{-- Header khusus cetak --}}
<div class="card" style="margin-bottom: 16px; display: none;" id="printReportHeader">
    <h1 style="margin: 0; font-size: 1.25rem;">SIAYAM BLANG PULO &mdash; {{ $report['mode'] === 'harian' ? 'Closing Harian' : 'Laporan Bulanan' }}</h1>
    <div>Periode: {{ $report['label_periode'] }} &bull; Dicetak oleh: {{ auth()->user()->nama_lengkap }}</div>
</div>

{{-- 3 KPI Cards --}}
<section class="kpi-grid">
    <div class="kpi-card kpi-card-red">
        <div class="kpi-label">TOTAL OMZET VALID</div>
        <div class="kpi-value">Rp {{ number_format($report['summary']['total_omzet'], 0, ',', '.') }}</div>
        <div class="kpi-sub">
            {{ $report['summary']['jumlah_selesai'] }} transaksi selesai ({{ $report['summary']['jumlah_batal'] }} batal)
        </div>
    </div>

    <div class="kpi-card kpi-card-cash">
        <div class="kpi-label">TOTAL PEMBAYARAN CASH</div>
        <div class="kpi-value">Rp {{ number_format($report['summary']['total_cash'], 0, ',', '.') }}</div>
        <div class="kpi-sub">
            {{ $report['summary']['jumlah_cash'] }} transaksi tunai ({{ $report['summary']['cash_pct'] }}%)
        </div>
    </div>

    <div class="kpi-card kpi-card-qris">
        <div class="kpi-label">TOTAL PEMBAYARAN QRIS</div>
        <div class="kpi-value">Rp {{ number_format($report['summary']['total_qris'], 0, ',', '.') }}</div>
        <div class="kpi-sub">
            {{ $report['summary']['jumlah_qris'] }} transaksi QRIS ({{ $report['summary']['qris_pct'] }}%)
        </div>
    </div>
</section>

{{-- Rekap Penjualan Menu --}}
<section class="card" style="margin-bottom: 20px;">
    <h2 class="card-title">
        Rekapitulasi Penjualan Menu &amp; {{ $report['mode'] === 'harian' ? 'Closing Harian' : 'Laporan Bulanan' }}
    </h2>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga Satuan</th>
                    <th>Terjual</th>
                    <th class="text-right">Subtotal Omzet</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['menu_recap'] as $row)
                    <tr>
                        <td style="font-weight: 700;">{{ $row->nama_menu }}</td>
                        <td><span class="badge badge-slate">{{ $row->kategori }}</span></td>
                        <td>Rp {{ number_format($row->harga_satuan, 0, ',', '.') }}</td>
                        <td>{{ $row->total_terjual }} {{ $row->kategori === 'Paket Ayam' ? 'porsi' : 'item' }}</td>
                        <td class="text-right" style="font-weight: 800;">
                            Rp {{ number_format($row->subtotal_omzet, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 28px; color: var(--text-subtle);">
                            Belum ada transaksi selesai pada periode {{ $report['label_periode'] }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Daftar Transaksi Periode (Audit Trail) --}}
<section class="card">
    <h2 class="card-title">Daftar Transaksi Periode Ini</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Waktu</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['transactions'] as $trx)
                    <tr class="{{ $trx->isDibatalkan() ? 'row-cancelled' : '' }}">
                        <td style="font-weight: 700;">
                            <a href="{{ route('kasir.nota', $trx->id_transaksi) }}" style="text-decoration: underline;">
                                {{ $trx->no_transaksi }}
                            </a>
                        </td>
                        <td>{{ $trx->waktu_transaksi->format('d/m/Y H:i') }}</td>
                        <td>{{ $trx->user?->nama_lengkap ?? '-' }}</td>
                        <td>{{ strtoupper($trx->metode_bayar) }}</td>
                        <td>
                            @if ($trx->isDibatalkan())
                                <span class="badge badge-pink">Dibatalkan</span>
                                @if ($trx->catatan_koreksi)
                                    <div style="font-size: 0.78rem; color: var(--pink-cancel-text); margin-top: 2px;">
                                        {{ $trx->catatan_koreksi }}
                                    </div>
                                @endif
                            @else
                                <span class="badge badge-green">Selesai</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <span class="{{ $trx->isDibatalkan() ? 'amount-cancelled' : '' }}" style="font-weight: 700;">
                                Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 24px; color: var(--text-subtle);">
                            Tidak ada transaksi pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('styles')
<style>
@media print {
    #printReportHeader {
        display: block !important;
    }
}
</style>
@endpush
