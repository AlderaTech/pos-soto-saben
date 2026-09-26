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
<body class="min-h-screen bg-[#e8efe6] font-sans text-[#203128]">
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -left-32 -top-40 h-[28rem] w-[28rem] rounded-full bg-emerald-200/40 blur-3xl"></div>
        <div class="absolute -bottom-48 -right-24 h-[32rem] w-[32rem] rounded-full bg-[#cbdcc9]/60 blur-3xl"></div>
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_12%_18%,rgba(255,255,255,0.72),transparent_35%),radial-gradient(ellipse_at_88%_82%,rgba(255,255,255,0.52),transparent_34%)]"></div>
    </div>

    <main class="relative flex min-h-screen items-center justify-center p-3 sm:p-6 lg:p-10">
        <div class="grid w-full max-w-[1120px] overflow-hidden rounded-[1.75rem] bg-[#fffefa] shadow-[0_28px_90px_-34px_rgba(23,56,35,0.32)] ring-1 ring-emerald-950/5 md:min-h-[620px] md:grid-cols-[0.94fr_1.06fr] lg:min-h-[680px] lg:grid-cols-[1.08fr_0.92fr]">
            <section aria-label="Suasana kedai Soto Saben" class="relative h-40 overflow-hidden bg-emerald-950 sm:h-48 md:order-1 md:h-auto">
                <img
                    src="{{ asset('images/login-pos-soto-saben.png') }}?v={{ filemtime(public_path('images/login-pos-soto-saben.png')) }}"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-[center_68%] md:object-[68%_center]"
                >
                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-b from-emerald-950/45 via-emerald-950/10 to-emerald-950/75 md:bg-gradient-to-br md:from-emerald-950/20 md:via-transparent md:to-emerald-950/75"></div>

                <div class="absolute inset-x-5 top-4 flex items-center gap-3 sm:inset-x-7 sm:top-6 md:inset-x-8 md:top-8">
                    <img
                        src="{{ asset('images/logo-soto-saben.png') }}?v={{ filemtime(public_path('images/logo-soto-saben.png')) }}"
                        alt="Logo Soto Saben"
                        class="h-10 w-10 shrink-0 rounded-xl bg-white object-cover p-1 shadow-lg shadow-emerald-950/20 sm:h-11 sm:w-11"
                    >
                    <div class="min-w-0 text-white">
                        <p class="truncate text-sm font-bold tracking-wide sm:text-base">Soto Saben</p>
                        <p class="mt-0.5 truncate text-[11px] font-medium text-white/75 sm:text-xs">Panel operasional kedai</p>
                    </div>
                </div>

                <div class="absolute inset-x-6 bottom-5 hidden text-white sm:bottom-7 md:inset-x-8 md:block lg:inset-x-10 lg:bottom-10">
                    <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium text-white/90 shadow-sm backdrop-blur-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        Kedai hangat, layanan tertata
                    </div>
                    <h2 class="max-w-[10rem] text-3xl font-semibold leading-tight tracking-tight lg:max-w-[15rem] lg:text-[2.5rem]">Sajikan rasa terbaik, kelola kedai dengan mudah.</h2>
                    <p class="mt-3 max-w-[12rem] text-sm leading-6 text-white/75 lg:max-w-[15rem]">Satu tempat untuk membantu tim Soto Saben melayani pelanggan setiap hari.</p>
                </div>
            </section>

            <section class="flex min-w-0 items-center justify-center px-5 py-7 sm:px-9 sm:py-9 md:order-2 md:px-8 md:py-12 lg:px-12">
                <div class="w-full max-w-[390px]">
                    <div class="mb-7 sm:mb-9">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-800">Soto Saben · Admin</p>
                        <h1 class="mt-2 text-[1.7rem] font-semibold tracking-tight text-[#1e2b23] sm:text-3xl">Selamat datang</h1>
                        <p class="mt-2 text-sm leading-6 text-zinc-600">Masuk untuk mengelola penjualan dan operasional kedai.</p>
                    </div>

                    <form method="post" action="{{ route('masuk.proses') }}" class="space-y-5">
                        @csrf

                        @if ($errors->any())
                            <div id="login-error" role="alert" aria-live="assertive" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-5 text-red-800">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-zinc-800">Email</label>
                            <input
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                type="email"
                                placeholder="nama@toko.com"
                                autocomplete="email"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                @if ($errors->has('email')) aria-describedby="login-error" @endif
                                class="w-full rounded-xl border border-[#d8e1d8] bg-white px-4 py-3 text-sm text-zinc-900 shadow-sm shadow-emerald-950/[0.03] outline-none placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100"
                                required
                                autofocus
                            >
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-zinc-800">Kata sandi</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                @if ($errors->has('password')) aria-describedby="login-error" @endif
                                class="w-full rounded-xl border border-[#d8e1d8] bg-white px-4 py-3 text-sm text-zinc-900 shadow-sm shadow-emerald-950/[0.03] outline-none placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100"
                                required
                            >
                        </div>

                        <label for="ingat" class="flex w-fit cursor-pointer items-center gap-3 py-0.5 text-sm text-zinc-700">
                            <input id="ingat" type="checkbox" name="ingat" value="1" class="h-4 w-4 rounded border-zinc-300 text-emerald-700 focus:ring-emerald-600">
                            Ingat sesi masuk
                        </label>

                        <button type="submit" class="tombol-utama mt-1 w-full rounded-xl py-3 text-sm font-semibold shadow-md shadow-emerald-900/15">
                            Masuk ke panel
                        </button>
                    </form>

                    <p class="mt-7 border-t border-emerald-950/8 pt-5 text-center text-xs leading-5 text-zinc-500 sm:mt-9">
                        Akses ini khusus untuk pengelola dan tim Soto Saben.
                    </p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
