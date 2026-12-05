@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php $pal = ['#2b5aa6', '#e9a23b', '#e5735a', '#3aa6b9', '#8e7cc3']; @endphp
<div class="au mb-5">
    <h1 class="text-2xl font-bold tracking-tight">Halo, Selamat Belanja! 👋</h1>
    <p class="mut text-sm mt-0.5">{{ now()->translatedFormat('l, j F Y') }} · {{ auth()->user()->name }}</p>
</div>

@if (blank(auth()->user()->security_question))
<div id="sec-hint" class="card au mb-4 hidden">
    <div class="flex items-start gap-3">
        <div class="ico shrink-0"><i class="bi bi-shield-exclamation"></i></div>
        <div class="flex-1 min-w-0">
            <p class="font-semibold">Pertanyaan rahasia belum diatur</p>
            <p class="mut text-sm">Tanpa pertanyaan rahasia, menu <b>Lupa kata sandi</b> tidak bisa dipakai untuk akun ini.</p>
            <a href="{{ route('pengaturan') }}" class="btn btn-o mt-3"><i class="bi bi-shield-check"></i> Atur sekarang</a>
        </div>
        <button type="button" class="ibtn" onclick="dismissSecurityHint()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>
</div>
@endif

<div class="grid gap-4 lg:grid-cols-2">
    <div class="space-y-4">
        <div class="au relative overflow-hidden rounded-[28px] p-5 text-white bg-linear-to-br from-[#1f4a8f] via-[#112c59] to-[#07142c] ring-1 ring-white/20 shadow-xl shadow-emerald-700/25">
            <div class="absolute -right-10 -top-12 w-44 h-44 rounded-full bg-white/10 backdrop-blur-md ring-1 ring-white/20"></div>
            <div class="absolute -left-8 -bottom-16 w-44 h-44 rounded-full bg-amber-300/20"></div>
            <div class="relative">
                <div class="flex justify-between items-center text-white/80 text-sm">
                    <span>Pengeluaran {{ $monthLabel }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-white/15 text-xs font-semibold">{{ $pct >= 0 ? '↑' : '↓' }} {{ abs($pct) }}% vs bulan lalu</span>
                </div>
                <div class="text-4xl font-bold tracking-tight mt-2 tabular-nums" data-n="{{ $total }}">@rp($total)</div>
                <div class="flex gap-2 mt-5">
                    <a href="{{ route('belanja') }}" class="btn bg-white text-[#173a73] flex-1 hover:bg-[#eef3fb]"><i class="bi bi-cart-plus"></i> Mulai Belanja</a>
                    <a href="{{ route('riwayat') }}" class="btn bg-white/15 text-white flex-1 hover:bg-white/25"><i class="bi bi-clock-history"></i> Riwayat</a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div class="card au"><div class="ico mb-2"><i class="bi bi-receipt"></i></div><div class="mut">Transaksi</div><div class="text-2xl font-bold tabular-nums" data-f="i" data-n="{{ $txCount }}">{{ $txCount }}</div></div>
            <div class="card au"><div class="ico mb-2"><i class="bi bi-bag-check"></i></div><div class="mut">Barang dibeli</div><div class="text-2xl font-bold tabular-nums" data-f="i" data-n="{{ $itemCount }}">{{ $itemCount }}</div></div>
        </div>

        <div class="card au">
            <h2 class="font-semibold mb-3">Pengeluaran Kumulatif</h2>
            <div class="relative h-52 w-full min-w-0 overflow-hidden"><canvas id="c1"></canvas></div>
        </div>
    </div>

    <div class="space-y-4">
        <div class="card au">
            <h2 class="font-semibold mb-4">Per Kategori</h2>
            @forelse ($categories as $name => $sum)
                <div class="mb-4 last:mb-0">
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="flex items-center gap-2"><i class="w-2.5 h-2.5 rounded-full" style="background:{{ $pal[$loop->index % 5] }}"></i>{{ $name }}</span>
                        <b class="tabular-nums">@rp($sum)</b>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div data-w="{{ $total > 0 ? round($sum / $total * 100, 1) : 0 }}" class="h-full rounded-full" style="background:{{ $pal[$loop->index % 5] }}"></div></div>
                </div>
            @empty
                <div class="mut">Belum ada belanja bulan ini</div>
            @endforelse
        </div>

        <div class="card au">
            <div class="flex justify-between items-center mb-1">
                <h2 class="font-semibold">Transaksi Terakhir</h2>
                <a class="text-sm font-semibold text-emerald-700" href="{{ route('riwayat') }}">Lihat semua</a>
            </div>
            @forelse ($recent as $t)
                <a href="{{ route('riwayat') }}" class="rowx transition hover:bg-slate-50 -mx-2 px-2 rounded-xl">
                    <x-avatar :name="$t->user->name" />
                    <div class="flex-1 min-w-0"><div class="font-semibold">{{ \App\Support\Fmt::date($t->shopped_on) }}</div><div class="mut">{{ $t->items_count }} barang · {{ $t->user->name }}</div></div>
                    <b class="tabular-nums">@rp($t->total)</b>
                </a>
            @empty
                <div class="mut py-3">Belum ada transaksi</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
// Pengingat mengatur pertanyaan rahasia (bisa ditutup, diingat di perangkat ini).
window.dismissSecurityHint = function () {
    localStorage.setItem('bk_sec_hint', '1');
    const el = document.getElementById('sec-hint');
    el && el.remove();
};
document.addEventListener('DOMContentLoaded', () => {
    const hint = document.getElementById('sec-hint');
    if (hint) {
        if (localStorage.getItem('bk_sec_hint') === '1') { hint.remove(); } else { hint.classList.remove('hidden'); }
    }

    const labels = @json($cumLabels), data = @json($cumData);
    let chart;
    function draw() {
        const dark = document.documentElement.classList.contains('dark');
        const tick = dark ? '#9fb0cc' : '#64748b';
        const ctx = document.getElementById('c1');
        const g = ctx.getContext('2d').createLinearGradient(0, 0, 0, 220);
        g.addColorStop(0, 'rgba(43,90,166,.35)'); g.addColorStop(1, 'rgba(43,90,166,0)');
        chart && chart.destroy();
        chart = new Chart(ctx, {
            type: 'line',
            data: { labels, datasets: [{ data, borderColor: '#2b5aa6', borderWidth: 3, backgroundColor: g, fill: true, tension: .35, pointRadius: 0 }] },
            options: {
                responsive: true, maintainAspectRatio: false, animation: { duration: 900, easing: 'easeOutQuart' },
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: tick } },
                    y: { grid: { color: dark ? 'rgba(255,255,255,.08)' : '#f1f5f9' }, border: { display: false }, ticks: { color: tick, callback: v => v >= 1000 ? (v / 1000) + 'rb' : v } },
                },
            },
        });
    }
    draw();
    addEventListener('themechange', draw);
});
</script>
@endpush
