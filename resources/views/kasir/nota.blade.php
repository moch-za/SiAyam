@extends('layouts.app')

@section('title', 'Nota ' . $transaksi->no_transaksi)

@section('content')
<div class="payment-layout">
    {{-- Ringkasan Transaksi (Non-Print) --}}
    <section class="card no-print">
        <h1 class="card-title">Detail Transaksi</h1>

        <div class="payment-banner" style="{{ $transaksi->isDibatalkan() ? 'background-color: var(--pink-cancel-bg); border-color: var(--pink-cancel-border);' : '' }}">
            <div class="payment-banner-meta">
                {{ $transaksi->no_transaksi }} &bull;
                {{ $transaksi->jenis_layanan === 'dine_in' ? 'Dine-In' : 'Takeaway' }} &bull;
                {{ strtoupper($transaksi->metode_bayar) }}
            </div>
            <div class="payment-banner-total {{ $transaksi->isDibatalkan() ? 'amount-cancelled' : '' }}">
                Total: Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}
            </div>
            @if ($transaksi->isDibatalkan())
                <div style="margin-top: 8px; color: var(--pink-cancel-text); font-weight: 700;">
                    DIBATALKAN &mdash; Alasan: {{ $transaksi->catatan_koreksi }}
                </div>
            @endif
        </div>

        <div style="display: grid; gap: 10px; margin-bottom: 18px; font-size: 0.92rem;">
            <div><strong>Waktu:</strong> {{ $transaksi->waktu_transaksi->format('d/m/Y H:i:s') }}</div>
            <div><strong>Kasir:</strong> {{ $transaksi->user?->nama_lengkap ?? '-' }}</div>
            <div><strong>Dibayar:</strong> Rp {{ number_format($transaksi->jumlah_dibayar, 0, ',', '.') }}</div>
            <div><strong>Kembalian:</strong> Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</div>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
            <button type="button" onclick="window.print()" class="btn btn-blue" style="flex: 1;">
                Cetak Nota
            </button>
            <a href="{{ route('kasir.index') }}" class="btn btn-green" style="flex: 1;">
                Transaksi Baru
            </a>
            <a href="{{ route('riwayat.index') }}" class="btn btn-soft">
                Riwayat Transaksi
            </a>
        </div>
    </section>

    {{-- Nota Siap Cetak --}}
    <section class="receipt-card print-only-center">
        <div class="receipt-header">
            <div style="font-weight: 800; font-size: 1.05rem;">SIAYAM BLANG PULO</div>
            <div style="font-size: 0.78rem;">Blang Pulo, Lhokseumawe</div>
            <div style="margin-top: 6px;">No: {{ $transaksi->no_transaksi }}</div>
            <div>{{ $transaksi->waktu_transaksi->format('d/m/Y H:i') }} &bull; Kasir: {{ $transaksi->user?->nama_lengkap ?? '-' }}</div>
            <div>Layanan: {{ $transaksi->jenis_layanan === 'dine_in' ? 'Dine-In' : 'Takeaway' }}</div>
        </div>

        <div>
            @foreach ($transaksi->details as $detail)
                <div style="margin-bottom: 8px;">
                    <div class="receipt-row">
                        <span>{{ $detail->jumlah }}x {{ $detail->menu?->nama_menu ?? 'Menu' }}</span>
                        <span>{{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div style="font-size: 0.76rem; color: var(--text-subtle);">
                        @ Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                        @if ($detail->varian_sambal !== 'tidak_ada')
                            &bull; [{{ $detail->labelVarian() }}]
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-row" style="font-weight: 800; font-size: 0.95rem;">
            <span>TOTAL</span>
            <span class="{{ $transaksi->isDibatalkan() ? 'amount-cancelled' : '' }}">
                Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}
            </span>
        </div>

        @if ($transaksi->metode_bayar === 'cash')
            <div class="receipt-row">
                <span>Tunai</span>
                <span>Rp {{ number_format($transaksi->jumlah_dibayar, 0, ',', '.') }}</span>
            </div>
            <div class="receipt-row">
                <span>Kembali</span>
                <span>Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</span>
            </div>
        @else
            <div class="receipt-row">
                <span>Metode</span>
                <span>QRIS (Terkonfirmasi)</span>
            </div>
        @endif

        <div style="text-align: center; margin-top: 16px;">
            @if ($transaksi->isDibatalkan())
                <span class="badge badge-pink">STATUS: DIBATALKAN</span>
                <div style="margin-top: 6px; font-size: 0.76rem; color: var(--pink-cancel-text);">
                    Catatan: {{ $transaksi->catatan_koreksi }}
                </div>
            @else
                <span class="badge badge-green">STATUS: SELESAI</span>
            @endif
        </div>

        <div class="no-print" style="margin-top: 16px;">
            <button type="button" onclick="window.print()" class="btn btn-blue btn-full">
                Cetak Nota
            </button>
        </div>
    </section>
</div>
@endsection
