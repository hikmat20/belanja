<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#112c59">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Belanja">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@yield('title', 'BelanjaKeluarga') · BelanjaKeluarga</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/img/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/img/icons/apple-touch-icon.png">
    <script>try{var m=localStorage.getItem("bk_theme")||"system";if(m=="dark"||(m=="system"&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.classList.add("dark")}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-800 antialiased min-h-screen">
<div class="blobs" aria-hidden="true"><i></i><i></i><i></i></div>

@auth
    @php
        $nav = [
            ['dashboard', 'Dashboard', 'bi-house-door', 'dashboard'],
            ['belanja', 'Belanja', 'bi-basket', 'belanja*'],
            ['items.index', 'Daftar Barang', 'bi-list-check', 'items.*'],
            ['riwayat', 'Riwayat', 'bi-clock-history', 'riwayat*'],
            ['laporan', 'Laporan', 'bi-bar-chart', 'laporan*'],
        ];
        // Navigasi bawah di HP: Riwayat dipindah ke halaman Laporan (tombol shortcut),
        // kursi terakhir dipakai tombol Pengaturan yang membuka panel.
        $mnav = [
            ['dashboard', 'Dashboard', 'bi-house-door', 'dashboard'],
            ['belanja', 'Belanja', 'bi-basket', 'belanja*'],
            ['items.index', 'Daftar Barang', 'bi-list-check', 'items.*'],
            ['laporan', 'Laporan', 'bi-bar-chart', 'laporan*'],
        ];
        $me = auth()->user();
    @endphp

    <aside class="hidden lg:flex fixed inset-y-0 left-0 w-64 flex-col bg-white/40 dark:bg-[rgba(8,14,28,.55)] backdrop-blur-2xl border-r border-white/60 dark:border-white/10 p-5 z-30">
        <div class="flex items-center gap-3 mb-8">
            <div class="w-10 h-10 rounded-2xl bg-linear-to-br from-emerald-400 to-emerald-800 text-white grid place-items-center text-lg shadow-lg shadow-emerald-600/30"><i class="bi bi-basket3-fill"></i></div>
            <div class="font-bold text-lg tracking-tight">BelanjaKeluarga</div>
        </div>
        <nav class="space-y-1">
            @foreach ($nav as $n)
                <a href="{{ route($n[0]) }}" class="nav-l {{ request()->routeIs($n[3]) ? 'nav-on' : '' }}"><i class="bi {{ $n[2] }}"></i>{{ $n[1] }}</a>
            @endforeach
            <a href="{{ route('pengaturan') }}" class="nav-l {{ request()->routeIs('pengaturan*') ? 'nav-on' : '' }}"><i class="bi bi-gear"></i>Pengaturan</a>
        </nav>
        <div data-net class="hidden mb-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                <i class="bi bi-wifi-off"></i> Offline
            </span>
        </div>
        <div class="mt-auto mb-3 flex items-center gap-3 p-1.5">
            <x-avatar :name="$me->name" />
            <div class="flex-1 min-w-0"><div class="font-semibold text-sm truncate">{{ $me->name }}</div><div class="mut">Sedang masuk</div></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="ibtn" title="Keluar"><i class="bi bi-box-arrow-right"></i></button></form>
        </div>
        <x-theme-switch :full="true" />
    </aside>

    <main class="relative z-10 lg:ml-64 max-w-5xl w-full overflow-x-hidden px-4 pt-6 pb-40 lg:px-8 lg:pb-32">
        <div class="lg:hidden flex items-center mb-2 empty:hidden">
            <div data-net class="hidden">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                    <i class="bi bi-wifi-off"></i> Offline
                </span>
            </div>
        </div>
        <div id="qbar" class="hidden au card mb-4 flex items-center gap-3 border-amber-300/70 bg-amber-50/80 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <i class="bi bi-cloud-arrow-up text-lg"></i>
            <span id="qbar-t" class="flex-1 text-sm font-semibold truncate"></span>
            <button type="button" id="qbar-sync" class="text-sm font-bold underline underline-offset-2">Sinkronkan</button>
            <button type="button" id="qbar-del" class="text-sm font-semibold opacity-70 hover:opacity-100" title="Buang antrean">Buang</button>
        </div>
        @yield('content')
    </main>

    <nav class="lg:hidden fixed z-40 inset-x-3 bottom-3" style="padding-bottom:env(safe-area-inset-bottom)">
        <div class="flex gap-1 p-1.5 bg-white/50 dark:bg-[rgba(12,20,38,.65)] backdrop-blur-2xl rounded-3xl shadow-xl shadow-slate-900/10 ring-1 ring-white/70 dark:ring-white/10">
            @foreach ($mnav as $n)
                <a href="{{ route($n[0]) }}" class="bn-l {{ request()->routeIs($n[3]) ? 'bn-on' : '' }}"><i class="bi {{ $n[2] }} text-xl leading-none"></i>{{ str_replace('Daftar ', '', $n[1]) }}</a>
            @endforeach
            <button type="button" class="bn-l {{ request()->routeIs('pengaturan*') ? 'bn-on' : '' }}" onclick="openM('#mn')" aria-haspopup="dialog">
                <i class="bi bi-gear text-xl leading-none"></i>Pengaturan
            </button>
        </div>
    </nav>

    {{-- Panel pengaturan dari navigasi bawah: profil, tema, keluar. --}}
    <div id="mn" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mn')">
        <div class="pn modal-p">
            <div class="flex items-center gap-3 mb-4">
                <x-avatar :name="$me->name" />
                <div class="flex-1 min-w-0">
                    <div class="font-bold truncate">{{ $me->name }}</div>
                    <div class="mut truncate">{{ '@'.$me->username }}</div>
                </div>
                <button type="button" class="ibtn" onclick="closeM('#mn')" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
            </div>

            <a href="{{ route('pengaturan') }}" class="btn btn-p w-full mb-4"><i class="bi bi-person-gear"></i> Profil &amp; pengaturan</a>

            <p class="mut text-xs font-semibold mb-2">Tampilan</p>
            <x-theme-switch :full="true" />

            <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf
                <button class="btn btn-o w-full text-rose-600 hover:text-rose-700"><i class="bi bi-box-arrow-right"></i> Keluar</button>
            </form>
        </div>
    </div>
@else
    <main class="relative z-10">@yield('content')</main>
@endauth

<div id="tc2" class="fixed top-4 inset-x-0 z-[70] flex flex-col items-center gap-2 pointer-events-none px-4"></div>
@stack('modals')
<script>
document.addEventListener('DOMContentLoaded', () => {
    @if (session('ok')) toast(@json(session('ok'))); @endif
    @if (session('warn')) toast(@json(session('warn')), true); @endif
    @if ($errors->any()) toast(@json($errors->first()), true); @endif
});
</script>
@stack('scripts')
</body>
</html>
