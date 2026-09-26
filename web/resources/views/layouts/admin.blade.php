<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul ?? config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v={{ filemtime(public_path('apple-touch-icon.png')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="admin-body {{ request()->routeIs('transaksi.detail') ? 'halaman-struk' : '' }} min-h-screen font-sans text-zinc-900">
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>
    <div class="admin-shell min-h-screen lg:flex">
        <aside class="admin-sidebar border-b border-zinc-200 bg-white shadow-sm shadow-zinc-950/5 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col lg:border-r lg:border-b-0">
            <div class="border-b border-zinc-100 p-3 sm:p-4 lg:p-5">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-soto-saben.png') }}?v={{ filemtime(public_path('images/logo-soto-saben.png')) }}" alt="Logo Soto Saben" class="h-10 w-10 shrink-0 rounded-xl bg-white object-cover p-1 shadow-sm shadow-emerald-950/10 ring-1 ring-emerald-100">
                    <div class="min-w-0">
                        <div class="truncate text-base font-bold tracking-tight">POS Soto Saben</div>
                        <div class="truncate text-xs font-medium text-zinc-500">Panel admin operasional</div>
                    </div>
                </div>
            </div>
            @php
                $kelompokNavigasi = [
                    'Operasional' => [
                        ['label' => 'Dasbor', 'route' => 'dasbor', 'aktif' => ['dasbor'], 'ikon' => 'lucide-layout-dashboard'],
                        ['label' => 'POS', 'route' => 'pos', 'aktif' => ['pos'], 'ikon' => 'lucide-monitor-cog'],
                        ['label' => 'Transaksi', 'route' => 'transaksi', 'aktif' => ['transaksi', 'transaksi.detail'], 'ikon' => 'lucide-receipt-text'],
                    ],
                    'Master Data' => [
                        ['label' => 'Kategori Menu', 'route' => 'kategori-menu', 'aktif' => ['kategori-menu'], 'ikon' => 'lucide-tags'],
                        ['label' => 'Menu', 'route' => 'menu', 'aktif' => ['menu'], 'ikon' => 'lucide-utensils'],
                        ['label' => 'QR Menu Publik', 'route' => 'qr-menu', 'aktif' => ['qr-menu'], 'ikon' => 'lucide-scan-qr-code'],
                    ],
                    'Laporan' => [
                        ['label' => 'Laporan Harian', 'route' => 'laporan.harian', 'aktif' => ['laporan.harian'], 'ikon' => 'lucide-calendar-days'],
                        ['label' => 'Laporan Bulanan', 'route' => 'laporan.bulanan', 'aktif' => ['laporan.bulanan'], 'ikon' => 'lucide-chart-column'],
                    ],
                    'Administrasi' => [
                        ['label' => 'Pengguna', 'route' => 'pengguna', 'aktif' => ['pengguna'], 'ikon' => 'lucide-users'],
                        ['label' => 'Aktivitas', 'route' => 'aktivitas', 'aktif' => ['aktivitas'], 'ikon' => 'lucide-history'],
                        ['label' => 'Pengaturan', 'route' => 'pengaturan', 'aktif' => ['pengaturan'], 'ikon' => 'lucide-settings'],
                    ],
                ];
            @endphp
            <nav aria-label="Navigasi admin" class="admin-nav flex gap-3 overflow-x-auto p-3 lg:block lg:flex-1 lg:space-y-6 lg:overflow-y-auto lg:p-4">
                @foreach ($kelompokNavigasi as $judulKelompok => $daftarNavigasi)
                    <div class="shrink-0 lg:block">
                        <div class="mb-2 hidden px-3 text-[11px] font-bold uppercase tracking-widest text-zinc-400 lg:block">{{ $judulKelompok }}</div>
                        <div class="flex gap-2 lg:block lg:space-y-1">
                            @foreach ($daftarNavigasi as $item)
                                @php($aktif = request()->routeIs(...$item['aktif']))
                                <a href="{{ route($item['route']) }}" class="nav-admin {{ $aktif ? 'nav-admin-aktif' : '' }}" @if ($aktif) aria-current="page" @endif>
                                    <span class="nav-admin-ikon {{ $aktif ? 'border-white/20 bg-white/15 text-white' : 'border-zinc-200 bg-zinc-50 text-zinc-500' }}">
                                        <x-dynamic-component :component="$item['ikon']" class="h-4 w-4" />
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="admin-sidebar-footer flex items-center gap-3 border-t border-zinc-100 p-3 lg:block lg:p-4">
                <div class="min-w-0 flex-1 rounded-xl bg-zinc-50 p-3 lg:mb-3">
                    <div class="truncate text-sm font-semibold text-zinc-900">{{ auth()->user()->nama ?? 'Pengguna' }}</div>
                    <div class="mt-0.5 truncate text-xs text-zinc-500">{{ ucfirst(auth()->user()->peran ?? 'admin') }}</div>
                </div>
                <form method="post" action="{{ route('keluar') }}" class="shrink-0 lg:block" data-confirm-title="Keluar dari sesi admin?" data-confirm-text="Anda akan keluar dari panel admin dan perlu masuk kembali untuk melanjutkan." data-confirm-button="Keluar" data-confirm-variant="neutral">
                    @csrf
                    <button class="tombol-sekunder lg:w-full">Keluar</button>
                </form>
            </div>
        </aside>

        <main id="konten-utama" class="admin-main min-w-0 flex-1 px-3 py-4 sm:px-6 sm:py-5 lg:px-8">
            <header class="admin-page-header mb-6 border-b border-zinc-200 pb-5">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Soto Saben · Admin</p>
                    <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">{{ $judul ?? 'Dasbor' }}</h1>
                </div>
            </header>

            @if (session('status'))
                <div class="admin-flash admin-flash-sukses mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status" data-admin-toast="{{ session('status') }}">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="admin-flash admin-flash-gagal mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert" aria-live="assertive">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('konten')
        </main>
    </div>
    @livewireScripts
</body>
</html>
