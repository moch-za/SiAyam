<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SiAyam POS') — Blang Pulo, Lhokseumawe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/siayam.css') }}">
    @stack('styles')
</head>
<body>
@auth
    <header class="navbar">
        <div class="navbar-inner">
            <a href="{{ route('kasir.index') }}" class="brand">
                <span class="brand-title">SIAYAM POS</span>
                <span class="brand-subtitle">Blang Pulo &bull; Lhokseumawe</span>
            </a>

            <button type="button" class="nav-toggle" id="navToggleBtn" aria-expanded="false" aria-controls="navCollapsible">
                Menu
            </button>

            <div class="nav-collapsible" id="navCollapsible" style="display: flex; flex: 1; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <nav class="nav-links" aria-label="Navigasi Utama">
                    <a href="{{ route('kasir.index') }}" class="nav-link {{ request()->routeIs('kasir.*') ? 'active' : '' }}">
                        Kasir (POS)
                    </a>
                    <a href="{{ route('riwayat.index') }}" class="nav-link {{ request()->routeIs('riwayat.*') ? 'active' : '' }}">
                        Riwayat
                    </a>
                    <a href="{{ route('stok.index') }}" class="nav-link {{ request()->routeIs('stok.*') ? 'active' : '' }}">
                        Stok Periodik
                    </a>
                    <a href="{{ route('laporan.harian') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                        {{ auth()->user()->isPemilik() ? 'Closing & Laporan' : 'Closing' }}
                    </a>

                    @if (auth()->user()->isPemilik())
                        <a href="{{ route('menu.index') }}" class="nav-link {{ request()->routeIs('menu.*') ? 'active' : '' }}">
                            Kelola Menu
                        </a>
                        <a href="{{ route('pengguna.index') }}" class="nav-link {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
                            Kelola Pengguna
                        </a>
                    @endif
                </nav>

                <div class="nav-user">
                    <span class="user-badge">
                        {{ auth()->user()->isPemilik() ? 'Pemilik' : 'Kasir' }}: {{ auth()->user()->nama_lengkap }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn btn-logout">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>
@endauth

<main class="@auth page-container @endauth">
    @auth
        @if (session('status'))
            <div class="alert alert-success no-print" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error no-print" role="alert">
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endauth

    @yield('content')
</main>

@auth
<script>
    (function () {
        const btn = document.getElementById('navToggleBtn');
        const menu = document.getElementById('navCollapsible');
        if (!btn || !menu) return;

        function syncMobileNav() {
            if (window.innerWidth <= 768) {
                if (!menu.classList.contains('open')) {
                    menu.style.display = 'none';
                }
            } else {
                menu.style.display = 'flex';
            }
        }

        btn.addEventListener('click', function () {
            const isOpen = menu.classList.toggle('open');
            menu.style.display = isOpen ? 'flex' : 'none';
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        window.addEventListener('resize', syncMobileNav);
        syncMobileNav();
    })();
</script>
@endauth

@stack('scripts')
</body>
</html>
