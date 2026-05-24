<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - POS Soto Saben</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v={{ filemtime(public_path('apple-touch-icon.png')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-950 font-sans text-zinc-900">
    <main class="relative flex min-h-screen items-center justify-center overflow-hidden p-3 sm:p-6">
        <img src="{{ asset('images/login-pos-soto-saben.png') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-b from-stone-950/45 via-stone-950/20 to-stone-950/60"></div>
        <div class="absolute inset-x-3 top-3 flex items-center justify-between text-white sm:inset-x-6 sm:top-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-soto-saben.png') }}?v={{ filemtime(public_path('images/logo-soto-saben.png')) }}" alt="Logo Soto Saben" class="h-10 w-10 rounded-lg bg-white object-cover p-1 shadow-lg shadow-stone-950/20">
                <div>
                    <div class="text-sm font-semibold uppercase tracking-[0.24em]">Soto Saben</div>
                    <div class="mt-1 text-xs text-white/70">Point of Sale Management</div>
                </div>
            </div>
            <div class="hidden rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-medium text-white/80 backdrop-blur md:block">
                Admin Web
            </div>
        </div>

        <form method="post" action="{{ route('masuk.proses') }}" class="group relative w-full max-w-md rounded-lg border border-white/40 bg-white/90 p-4 shadow-2xl shadow-stone-950/30 backdrop-blur-md transition duration-300 ease-out hover:bg-white/95 hover:shadow-stone-950/40 sm:p-7">
            @csrf
            <div class="mb-6 flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 sm:text-3xl">Masuk Admin</h1>
                    <p class="mt-2 text-sm leading-6 text-zinc-600">Gunakan akun admin atau pemilik toko.</p>
                </div>
                <img src="{{ asset('images/logo-soto-saben.png') }}?v={{ filemtime(public_path('images/logo-soto-saben.png')) }}" alt="Logo Soto Saben" class="h-12 w-12 shrink-0 rounded-lg bg-white object-cover shadow-lg shadow-emerald-900/10 ring-1 ring-zinc-200 transition duration-300 group-hover:scale-105">
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <label class="block text-sm font-medium text-zinc-800">Email</label>
            <input name="email" value="{{ old('email') }}" type="email" placeholder="Masukkan email admin" class="mt-2 w-full rounded-md border border-zinc-300 bg-white px-3 py-2.5 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100 sm:px-4 sm:py-3" required autofocus>

            <label class="mt-5 block text-sm font-medium text-zinc-800">Kata Sandi</label>
            <input name="password" type="password" placeholder="Masukkan kata sandi" class="mt-2 w-full rounded-md border border-zinc-300 bg-white px-3 py-2.5 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100 sm:px-4 sm:py-3" required>

            <label class="mt-5 flex items-center gap-3 text-sm text-zinc-700">
                <input type="checkbox" name="ingat" value="1" class="h-4 w-4 rounded border-zinc-300 text-emerald-700 focus:ring-emerald-600">
                Ingat sesi masuk
            </label>

            <button class="tombol-utama mt-7 w-full py-3 font-semibold">Masuk</button>
        </form>
    </main>
</body>
</html>
