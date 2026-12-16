@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
<div class="payment-layout">
    {{-- Konfirmasi Pembayaran --}}
    <section class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
            <h1 class="card-title" style="margin: 0;">Konfirmasi Pembayaran</h1>
            <a href="{{ route('kasir.index') }}" class="btn btn-soft" style="min-height: 40px; padding: 6px 12px; font-size: 0.85rem;">
                &larr; Kembali ke Kasir
            </a>
        </div>

        <div class="payment-banner">
            <div class="payment-banner-meta">
                {{ $previewNoTransaksi }} &bull; {{ $cart['jenis_layanan'] === 'dine_in' ? 'Dine-In' : 'Takeaway' }}
            </div>
            <div class="payment-banner-total">
                Total Tagihan: Rp {{ number_format($cart['total_bayar'], 0, ',', '.') }}
            </div>
        </div>

        <form method="POST" action="{{ route('kasir.checkout') }}" id="checkoutForm">
            @csrf
            <input type="hidden" name="jenis_layanan" value="{{ $cart['jenis_layanan'] }}">
            <input type="hidden" name="metode_bayar" id="metodeBayarInput" value="{{ old('metode_bayar', 'cash') }}">

            <div class="form-group">
                <label class="form-label">Metode pembayaran</label>
                <div class="method-grid">
                    <button
                        type="button"
                        id="btnMethodCash"
                        class="btn {{ old('metode_bayar', 'cash') === 'cash' ? 'btn-green' : 'btn-soft' }}"
                    >
                        Cash (Tunai)
                    </button>
                    <button
                        type="button"
                        id="btnMethodQris"
                        class="btn {{ old('metode_bayar') === 'qris' ? 'btn-blue' : 'btn-soft' }}"
                    >
                        QRIS (Manual)
                    </button>
                </div>
            </div>

            {{-- Section Cash --}}
            <div id="cashSection" style="{{ old('metode_bayar', 'cash') === 'cash' ? '' : 'display:none;' }}">
                <div class="form-group">
                    <label for="jumlahDibayarInput" class="form-label">Uang tunai diterima (Rp)</label>
                    <input
                        type="number"
                        id="jumlahDibayarInput"
                        name="jumlah_dibayar"
                        class="form-control"
                        min="{{ $cart['total_bayar'] }}"
                        step="500"
                        value="{{ old('jumlah_dibayar', $cart['total_bayar']) }}"
                        style="font-size: 1.2rem; font-weight: 800;"
                    >
                </div>

                <div class="pill-group" style="margin-bottom: 14px;">
                    <button type="button" class="pill quick-cash" data-amount="{{ $cart['total_bayar'] }}">Uang Pas</button>
                    <button type="button" class="pill quick-cash" data-amount="20000">Rp 20.000</button>
                    <button type="button" class="pill quick-cash" data-amount="50000">Rp 50.000</button>
                    <button type="button" class="pill quick-cash" data-amount="100000">Rp 100.000</button>
                </div>

                <div class="kembalian-box" id="kembalianBox">
                    <span id="kembalianLabel">Kembalian otomatis</span>
                    <span id="kembalianValue" style="font-size: 1.25rem; font-weight: 800;">Rp 0</span>
                </div>
            </div>

            {{-- Section QRIS --}}
            <div id="qrisSection" style="{{ old('metode_bayar') === 'qris' ? '' : 'display:none;' }}">
                <div class="alert alert-warning">
                    Mode QRIS: wajib centang konfirmasi bukti transfer yang sudah diperiksa kasir.
                </div>
                <input type="hidden" name="qris_confirmed" value="0">
                <label style="display: flex; align-items: flex-start; gap: 10px; padding: 14px; border: 1px solid var(--qris-border); background: var(--qris-soft); border-radius: var(--radius-sm); cursor: pointer; margin-bottom: 16px;">
                    <input
                        type="checkbox"
                        name="qris_confirmed"
                        id="qrisConfirmedInput"
                        value="1"
                        {{ old('qris_confirmed') ? 'checked' : '' }}
                        style="width: 22px; height: 22px; margin-top: 2px;"
                    >
                    <span style="font-weight: 600; color: var(--text-main);">
                        Saya sudah memeriksa bukti pembayaran QRIS pelanggan senilai
                        <strong>Rp {{ number_format($cart['total_bayar'], 0, ',', '.') }}</strong>.
                    </span>
                </label>
            </div>

            <button type="submit" id="submitCheckoutBtn" class="btn btn-red btn-full">
                Simpan Transaksi &amp; Tampilkan Nota
            </button>
        </form>
    </section>

    {{-- Pratinjau Nota --}}
    <aside class="receipt-card">
        <div class="receipt-header">
            <div style="font-weight: 800; font-size: 1rem;">SIAYAM BLANG PULO</div>
            <div>No: {{ $previewNoTransaksi }}</div>
            <div>{{ now()->format('d/m/Y H:i') }} &bull; Kasir: {{ auth()->user()->nama_lengkap }}</div>
            <div>Layanan: {{ $cart['jenis_layanan'] === 'dine_in' ? 'Dine-In' : 'Takeaway' }}</div>
        </div>

        <div>
            @foreach ($cart['items'] as $item)
                <div style="margin-bottom: 8px;">
                    <div class="receipt-row">
                        <span>{{ $item['jumlah'] }}x {{ $item['nama_menu'] }}</span>
                        <span>{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    @if ($item['varian_sambal'] !== 'tidak_ada')
                        <div style="font-size: 0.78rem; color: var(--text-subtle);">
                            [Sambal {{ ucfirst($item['varian_sambal']) }}]
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-row" style="font-weight: 800; font-size: 0.95rem;">
            <span>TOTAL</span>
            <span>Rp {{ number_format($cart['total_bayar'], 0, ',', '.') }}</span>
        </div>
        <div class="receipt-row" id="previewPaidRow">
            <span id="previewMethodLabel">Tunai</span>
            <span id="previewPaidValue">Rp {{ number_format($cart['total_bayar'], 0, ',', '.') }}</span>
        </div>
        <div class="receipt-row" id="previewChangeRow">
            <span>Kembali</span>
            <span id="previewChangeValue">Rp 0</span>
        </div>

        <div style="text-align: center; margin-top: 16px;">
            <span class="badge badge-gold">PRATINJAU SEBELUM SIMPAN</span>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const totalBayar = {{ (int) $cart['total_bayar'] }};
    const metodeInput = document.getElementById('metodeBayarInput');
    const btnCash = document.getElementById('btnMethodCash');
    const btnQris = document.getElementById('btnMethodQris');
    const cashSection = document.getElementById('cashSection');
    const qrisSection = document.getElementById('qrisSection');
    const cashInput = document.getElementById('jumlahDibayarInput');
    const qrisCheck = document.getElementById('qrisConfirmedInput');
    const kembalianBox = document.getElementById('kembalianBox');
    const kembalianLabel = document.getElementById('kembalianLabel');
    const kembalianValue = document.getElementById('kembalianValue');
    const submitBtn = document.getElementById('submitCheckoutBtn');

    const previewMethodLabel = document.getElementById('previewMethodLabel');
    const previewPaidValue = document.getElementById('previewPaidValue');
    const previewChangeRow = document.getElementById('previewChangeRow');
    const previewChangeValue = document.getElementById('previewChangeValue');

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function syncState() {
        const metode = metodeInput.value;

        if (metode === 'cash') {
            btnCash.classList.add('btn-green');
            btnCash.classList.remove('btn-soft');
            btnQris.classList.add('btn-soft');
            btnQris.classList.remove('btn-blue');

            cashSection.style.display = 'block';
            qrisSection.style.display = 'none';
            cashInput.required = true;
            qrisCheck.required = false;

            const paid = parseInt(cashInput.value || '0', 10);
            const change = paid - totalBayar;

            if (change < 0) {
                kembalianBox.classList.add('insufficient');
                kembalianLabel.textContent = 'Uang tunai kurang';
                kembalianValue.textContent = formatRupiah(Math.abs(change));
                submitBtn.disabled = true;
            } else {
                kembalianBox.classList.remove('insufficient');
                kembalianLabel.textContent = 'Kembalian otomatis';
                kembalianValue.textContent = formatRupiah(change);
                submitBtn.disabled = false;
            }

            previewMethodLabel.textContent = 'Tunai';
            previewPaidValue.textContent = formatRupiah(paid);
            previewChangeRow.style.display = 'flex';
            previewChangeValue.textContent = formatRupiah(Math.max(0, change));
        } else {
            btnQris.classList.add('btn-blue');
            btnQris.classList.remove('btn-soft');
            btnCash.classList.add('btn-soft');
            btnCash.classList.remove('btn-green');

            cashSection.style.display = 'none';
            qrisSection.style.display = 'block';
            cashInput.required = false;
            qrisCheck.required = true;

            submitBtn.disabled = !qrisCheck.checked;

            previewMethodLabel.textContent = 'QRIS (Lunas)';
            previewPaidValue.textContent = formatRupiah(totalBayar);
            previewChangeRow.style.display = 'none';
        }
    }

    btnCash.addEventListener('click', function () {
        metodeInput.value = 'cash';
        syncState();
    });

    btnQris.addEventListener('click', function () {
        metodeInput.value = 'qris';
        syncState();
    });

    cashInput.addEventListener('input', syncState);
    qrisCheck.addEventListener('change', syncState);

    document.querySelectorAll('.quick-cash').forEach(function (chip) {
        chip.addEventListener('click', function () {
            cashInput.value = chip.getAttribute('data-amount');
            syncState();
        });
    });

    syncState();
})();
</script>
@endpush
