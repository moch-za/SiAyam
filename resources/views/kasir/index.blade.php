@extends('layouts.app')

@section('title', 'Kasir (POS)')

@section('content')
<div class="pos-layout">
    {{-- Katalog Menu --}}
    <section>
        <div class="card" style="padding: 16px;">
            <form method="GET" action="{{ route('kasir.index') }}" id="menuSearchForm" style="margin-bottom: 12px;">
                <input
                    type="search"
                    name="search"
                    id="menuSearchInput"
                    class="form-control"
                    value="{{ $search }}"
                    placeholder="Cari menu, misal: Bawang Putih, Crispy..."
                    aria-label="Cari menu"
                >
                <input type="hidden" name="kategori" id="kategoriHidden" value="{{ $activeKategori }}">
            </form>

            <div class="pill-group" role="tablist" aria-label="Filter kategori menu">
                @foreach ($counts as $kategori => $jumlah)
                    <button
                        type="button"
                        class="pill kategori-pill {{ $activeKategori === $kategori ? 'active' : '' }}"
                        data-kategori="{{ $kategori }}"
                    >
                        {{ $kategori }} ({{ $jumlah }})
                    </button>
                @endforeach
            </div>
        </div>

        <div class="menu-grid" id="menuGrid">
            @forelse ($menus as $menu)
                <article
                    class="menu-card"
                    data-name="{{ mb_strtolower($menu->nama_menu) }}"
                    data-kategori="{{ $menu->kategori }}"
                >
                    @if ($menu->foto_menu)
                        <img class="menu-photo" src="{{ Storage::url($menu->foto_menu) }}" alt="{{ $menu->nama_menu }}">
                    @else
                        <div class="menu-photo-placeholder" role="img" aria-label="Foto {{ $menu->nama_menu }} belum tersedia">
                            Foto menu belum tersedia
                        </div>
                    @endif
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 6px;">
                            @if ($menu->kategori === 'Paket Ayam')
                                <span class="badge badge-gold">Paket Ayam</span>
                            @elseif ($menu->kategori === 'Tambahan')
                                <span class="badge badge-slate">Tambahan</span>
                            @else
                                <span class="badge badge-blue">Minuman</span>
                            @endif
                            <span class="badge badge-green">Aktif</span>
                        </div>

                        <h3 class="menu-card-name">{{ $menu->nama_menu }}</h3>
                        <div class="menu-card-price">Rp {{ number_format($menu->harga, 0, ',', '.') }}</div>
                        <div style="font-size: 0.8rem; color: var(--text-subtle); margin-top: 4px;">
                            {{ $menu->punya_varian_sambal ? 'Varian: Sambal Merah / Hijau' : 'Tanpa varian' }}
                        </div>
                    </div>

                    <form method="POST" action="{{ route('kasir.cart.add') }}" class="add-cart-form" style="margin-top: 6px;">
                        @csrf
                        <input type="hidden" name="id_menu" value="{{ $menu->id_menu }}">

                        @if ($menu->punya_varian_sambal)
                            <div class="sambal-selector" style="margin-bottom: 10px;">
                                <div class="sambal-option">
                                    <input
                                        type="radio"
                                        id="sambal-merah-{{ $menu->id_menu }}"
                                        name="varian_sambal"
                                        value="merah"
                                        checked
                                    >
                                    <label for="sambal-merah-{{ $menu->id_menu }}">Sambal Merah</label>
                                </div>
                                <div class="sambal-option">
                                    <input
                                        type="radio"
                                        id="sambal-hijau-{{ $menu->id_menu }}"
                                        name="varian_sambal"
                                        value="hijau"
                                    >
                                    <label for="sambal-hijau-{{ $menu->id_menu }}">Sambal Hijau</label>
                                </div>
                            </div>
                        @else
                            <input type="hidden" name="varian_sambal" value="tidak_ada">
                        @endif

                        <button type="submit" class="btn btn-red btn-full">
                            + Tambah ke Pesanan
                        </button>
                    </form>
                </article>
            @empty
                <div class="card" style="grid-column: 1 / -1; text-align: center; color: var(--text-subtle);">
                    Menu tidak ditemukan atau belum tersedia.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Keranjang Pesanan Aktif --}}
    <aside class="card cart-panel">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h2 class="card-title" style="margin: 0;">Keranjang Pesanan Aktif</h2>
            <button
                type="button"
                id="clearCartBtn"
                class="btn btn-soft"
                style="min-height: 36px; padding: 4px 10px; font-size: 0.78rem; {{ empty($cart['items']) ? 'display:none;' : '' }}"
            >
                Kosongkan
            </button>
        </div>

        <div class="layanan-toggle" role="group" aria-label="Pilih jenis layanan">
            <button
                type="button"
                class="btn layanan-btn {{ $cart['jenis_layanan'] === 'dine_in' ? 'btn-red' : 'btn-soft' }}"
                data-layanan="dine_in"
            >
                Dine-In
            </button>
            <button
                type="button"
                class="btn layanan-btn {{ $cart['jenis_layanan'] === 'takeaway' ? 'btn-red' : 'btn-soft' }}"
                data-layanan="takeaway"
            >
                Takeaway
            </button>
        </div>

        <div class="cart-list" id="cartList">
            @forelse ($cart['items'] as $idx => $item)
                <div class="cart-item">
                    <div class="cart-item-top">
                        <div>
                            <div class="cart-item-name">{{ $idx + 1 }}. {{ $item['nama_menu'] }}</div>
                            @if ($item['varian_sambal'] === 'merah')
                                <div style="font-size: 0.8rem; font-weight: 700; color: var(--red-primary);">Sambal Merah</div>
                            @elseif ($item['varian_sambal'] === 'hijau')
                                <div style="font-size: 0.8rem; font-weight: 700; color: var(--cash-green);">Sambal Hijau</div>
                            @else
                                <div style="font-size: 0.8rem; color: var(--text-subtle);">Tanpa varian</div>
                            @endif
                        </div>
                        <button
                            type="button"
                            class="qty-btn remove-item-btn"
                            data-key="{{ $item['key'] }}"
                            title="Hapus item"
                            style="color: var(--red-primary);"
                        >&times;</button>
                    </div>
                    <div class="cart-item-bottom">
                        <div class="qty-stepper">
                            <button type="button" class="qty-btn dec-qty-btn" data-key="{{ $item['key'] }}" data-qty="{{ $item['jumlah'] - 1 }}">&minus;</button>
                            <span style="min-width: 24px; text-align: center; font-weight: 700;">{{ $item['jumlah'] }}</span>
                            <button type="button" class="qty-btn inc-qty-btn" data-key="{{ $item['key'] }}" data-qty="{{ $item['jumlah'] + 1 }}">+</button>
                            <span style="font-size: 0.82rem; color: var(--text-subtle); margin-left: 4px;">
                                x Rp {{ number_format($item['harga'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div style="font-weight: 800; color: var(--text-main);">
                            Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            @empty
                <div id="emptyCartMsg" style="text-align: center; padding: 28px 12px; color: var(--text-subtle); font-size: 0.9rem;">
                    Belum ada pesanan dipilih. Pilih menu di sebelah kiri.
                </div>
            @endforelse
        </div>

        <div class="total-box">
            <span class="total-box-label">TOTAL TAGIHAN</span>
            <span class="total-box-value" id="cartTotalValue">
                Rp {{ number_format($cart['total_bayar'], 0, ',', '.') }}
            </span>
        </div>

        <a
            href="{{ route('kasir.payment') }}"
            id="checkoutLinkBtn"
            class="btn btn-green btn-full {{ empty($cart['items']) ? 'disabled' : '' }}"
            @if (empty($cart['items'])) aria-disabled="true" onclick="return false;" style="opacity:0.55;pointer-events:none;" @endif
        >
            Lanjut ke Pembayaran
        </a>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const searchInput = document.getElementById('menuSearchInput');
    const kategoriPills = document.querySelectorAll('.kategori-pill');
    const menuCards = document.querySelectorAll('#menuGrid .menu-card');
    let currentKategori = @json($activeKategori);

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function filterMenus() {
        const term = (searchInput.value || '').trim().toLowerCase();
        menuCards.forEach(function (card) {
            const name = card.getAttribute('data-name') || '';
            const kat = card.getAttribute('data-kategori') || '';
            const matchSearch = term === '' || name.includes(term);
            const matchKat = currentKategori === 'Semua' || kat === currentKategori;
            card.style.display = (matchSearch && matchKat) ? 'flex' : 'none';
        });
    }

    searchInput.addEventListener('input', filterMenus);

    kategoriPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            currentKategori = pill.getAttribute('data-kategori');
            kategoriPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            filterMenus();
        });
    });

    async function postJson(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        });
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            alert(err.message || 'Terjadi kesalahan saat memperbarui keranjang.');
            return null;
        }
        return res.json();
    }

    function renderCart(cart) {
        const cartList = document.getElementById('cartList');
        const totalEl = document.getElementById('cartTotalValue');
        const checkoutBtn = document.getElementById('checkoutLinkBtn');
        const clearBtn = document.getElementById('clearCartBtn');

        document.querySelectorAll('.layanan-btn').forEach(function (btn) {
            const active = btn.getAttribute('data-layanan') === cart.jenis_layanan;
            btn.classList.toggle('btn-red', active);
            btn.classList.toggle('btn-soft', !active);
        });

        totalEl.textContent = formatRupiah(cart.total_bayar);

        if (!cart.items || cart.items.length === 0) {
            cartList.innerHTML = '<div style="text-align: center; padding: 28px 12px; color: var(--text-subtle); font-size: 0.9rem;">Belum ada pesanan dipilih. Pilih menu di sebelah kiri.</div>';
            checkoutBtn.setAttribute('aria-disabled', 'true');
            checkoutBtn.style.opacity = '0.55';
            checkoutBtn.style.pointerEvents = 'none';
            checkoutBtn.onclick = function () { return false; };
            clearBtn.style.display = 'none';
            return;
        }

        clearBtn.style.display = 'inline-flex';
        checkoutBtn.removeAttribute('aria-disabled');
        checkoutBtn.style.opacity = '1';
        checkoutBtn.style.pointerEvents = 'auto';
        checkoutBtn.onclick = null;

        cartList.innerHTML = cart.items.map(function (item, idx) {
            let varianHtml = '<div style="font-size: 0.8rem; color: var(--text-subtle);">Tanpa varian</div>';
            if (item.varian_sambal === 'merah') {
                varianHtml = '<div style="font-size: 0.8rem; font-weight: 700; color: var(--red-primary);">Sambal Merah</div>';
            } else if (item.varian_sambal === 'hijau') {
                varianHtml = '<div style="font-size: 0.8rem; font-weight: 700; color: var(--cash-green);">Sambal Hijau</div>';
            }

            return `
                <div class="cart-item">
                    <div class="cart-item-top">
                        <div>
                            <div class="cart-item-name">${idx + 1}. ${escapeHtml(item.nama_menu)}</div>
                            ${varianHtml}
                        </div>
                        <button type="button" class="qty-btn remove-item-btn" data-key="${escapeHtml(item.key)}" title="Hapus item" style="color: var(--red-primary);">&times;</button>
                    </div>
                    <div class="cart-item-bottom">
                        <div class="qty-stepper">
                            <button type="button" class="qty-btn dec-qty-btn" data-key="${escapeHtml(item.key)}" data-qty="${item.jumlah - 1}">&minus;</button>
                            <span style="min-width: 24px; text-align: center; font-weight: 700;">${item.jumlah}</span>
                            <button type="button" class="qty-btn inc-qty-btn" data-key="${escapeHtml(item.key)}" data-qty="${item.jumlah + 1}">+</button>
                            <span style="font-size: 0.82rem; color: var(--text-subtle); margin-left: 4px;">x ${formatRupiah(item.harga)}</span>
                        </div>
                        <div style="font-weight: 800; color: var(--text-main);">${formatRupiah(item.subtotal)}</div>
                    </div>
                </div>
            `;
        }).join('');
    }

    document.querySelectorAll('.add-cart-form').forEach(function (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd = new FormData(form);
            const data = await postJson(@json(route('kasir.cart.add')), {
                id_menu: Number(fd.get('id_menu')),
                varian_sambal: fd.get('varian_sambal') || 'tidak_ada',
                jumlah: 1
            });
            if (data && data.cart) {
                renderCart(data.cart);
            }
        });
    });

    document.querySelectorAll('.layanan-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const data = await postJson(@json(route('kasir.cart.layanan')), {
                jenis_layanan: btn.getAttribute('data-layanan')
            });
            if (data && data.cart) {
                renderCart(data.cart);
            }
        });
    });

    document.getElementById('clearCartBtn').addEventListener('click', async function () {
        const data = await postJson(@json(route('kasir.cart.clear')), {});
        if (data && data.cart) {
            renderCart(data.cart);
        }
    });

    document.getElementById('cartList').addEventListener('click', async function (e) {
        const target = e.target.closest('button');
        if (!target) return;

        if (target.classList.contains('remove-item-btn')) {
            const data = await postJson(@json(route('kasir.cart.remove')), {
                key: target.getAttribute('data-key')
            });
            if (data && data.cart) renderCart(data.cart);
        } else if (target.classList.contains('dec-qty-btn') || target.classList.contains('inc-qty-btn')) {
            const data = await postJson(@json(route('kasir.cart.update')), {
                key: target.getAttribute('data-key'),
                jumlah: Number(target.getAttribute('data-qty'))
            });
            if (data && data.cart) renderCart(data.cart);
        }
    });
})();
</script>
@endpush
