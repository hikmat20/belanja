@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="au flex flex-wrap justify-between items-center gap-3 mb-4">
    <h1 class="text-2xl font-bold tracking-tight">Laporan</h1>
    <div class="flex items-center gap-2">
        <form method="GET">
            <select name="bulan" class="inp w-auto py-2 text-sm" onchange="this.form.submit()" aria-label="Bulan">
                @foreach ($months->push($month)->unique()->sortDesc()->values() as $m)
                    <option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::parse($m.'-01')->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('riwayat') }}" class="btn btn-o px-3 py-2 text-sm" title="Riwayat belanja">
            <i class="bi bi-clock-history"></i> Riwayat
        </a>
        <a href="{{ route('laporan.ekspor', ['bulan' => $month]) }}" class="btn btn-o px-3 py-2 text-sm" title="Unduh Excel (CSV)">
            <i class="bi bi-file-earmark-spreadsheet"></i> Excel
        </a>
        <a href="{{ route('laporan.cetak', ['bulan' => $month]) }}" target="_blank" rel="noopener" class="btn btn-o px-3 py-2 text-sm" title="Cetak atau simpan PDF">
            <i class="bi bi-printer"></i> PDF
        </a>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <div class="au lg:col-span-2 relative overflow-hidden rounded-[28px] p-5 text-white bg-linear-to-br from-[#1f2a3d] to-[#0a1120] ring-1 ring-white/10 shadow-xl">
        <div class="absolute -right-8 -top-10 w-40 h-40 rounded-full bg-emerald-400/15"></div>
        <div class="relative">
            <div class="text-slate-300 text-sm">Total pengeluaran {{ $monthLabel }}</div>
            <div class="text-4xl font-bold tracking-tight mt-1 tabular-nums" data-n="{{ $total }}">@rp($total)</div>
            <span class="inline-block mt-2 px-2.5 py-1 rounded-full text-xs font-semibold {{ $pct > 0 ? 'bg-rose-500/20 text-rose-300' : 'bg-green-500/20 text-green-300' }}">{{ $pct > 0 ? '↑' : '↓' }} {{ abs($pct) }}% dibanding bulan lalu</span>
        </div>
    </div>

    <div class="card au"><h2 class="font-semibold mb-3">Pengeluaran Harian</h2><div class="relative h-52 w-full min-w-0 overflow-hidden"><canvas id="c2"></canvas></div></div>
    <div class="card au"><h2 class="font-semibold mb-3">Per Kategori</h2><div class="relative h-52 w-full min-w-0 overflow-hidden"><canvas id="c3"></canvas></div></div>

    <div class="card au">
        <h2 class="font-semibold mb-1">Barang Paling Sering Dibeli</h2>
        @forelse ($top as $row)
            <div class="rowx"><div class="ico w-9 h-9 text-sm font-bold">{{ $loop->iteration }}</div><div class="flex-1 truncate">{{ $row->name }}</div><b class="text-emerald-700">{{ $row->freq }}×</b></div>
        @empty
            <div class="mut py-3">Belum ada data</div>
        @endforelse
    </div>
    <div class="card au"><h2 class="font-semibold mb-3">Perbandingan Antarbulan</h2><div class="relative h-52 w-full min-w-0 overflow-hidden"><canvas id="c4"></canvas></div></div>

    <div class="card au lg:col-span-2">
        <div class="flex justify-between items-center gap-3 mb-3">
            <h2 class="font-semibold">Riwayat Harga Barang</h2>
            <select id="pi" class="inp w-auto max-w-[55%] py-2 text-sm" onchange="drawPrice()">
                @foreach ($priceNames as $n)<option>{{ $n }}</option>@endforeach
            </select>
        </div>
        <div class="relative h-52 w-full min-w-0 overflow-hidden"><canvas id="c5"></canvas></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const daily = @json($daily), catLabels = @json($categories->keys()), catVals = @json($categories->values()),
          cmp = @json($compare), prices = @json($prices);
    const PAL = ['#2b5aa6', '#e9a23b', '#e5735a', '#3aa6b9', '#8e7cc3'];
    const charts = {};
    const dark = () => document.documentElement.classList.contains('dark');
    const rupiah = (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID');

    function scales() {
        const tick = dark() ? '#9fb0cc' : '#64748b';
        return {
            x: { grid: { display: false }, border: { display: false }, ticks: { color: tick } },
            y: { grid: { color: dark() ? 'rgba(255,255,255,.08)' : '#f1f5f9' }, border: { display: false },
                 ticks: { color: tick, callback: (v) => v >= 1000 ? (v / 1000) + 'rb' : v } },
        };
    }
    function mk(id, cfg) {
        charts[id] && charts[id].destroy();
        cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false, animation: { duration: 900, easing: 'easeOutQuart' } }, cfg.options || {});
        charts[id] = new Chart(document.getElementById(id), cfg);
    }
    function gradient(id) {
        const g = document.getElementById(id).getContext('2d').createLinearGradient(0, 0, 0, 220);
        g.addColorStop(0, 'rgba(43,90,166,.35)'); g.addColorStop(1, 'rgba(43,90,166,0)');
        return g;
    }
    window.drawPrice = function () {
        const sel = document.getElementById('pi'); if (!sel || !sel.value) return;
        const pts = prices[sel.value] || [];
        mk('c5', {
            type: 'line',
            data: { labels: pts.map((x) => x.d), datasets: [{ data: pts.map((x) => x.p), borderColor: '#2b5aa6', borderWidth: 3, backgroundColor: gradient('c5'), fill: true, tension: .3,
                pointBackgroundColor: '#fff', pointBorderColor: '#2b5aa6', pointBorderWidth: 2, pointRadius: 5 }] },
            options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => rupiah(c.parsed.y) } } }, scales: scales() },
        });
    };
    function draw() {
        mk('c2', { type: 'bar', data: { labels: daily.map((_, i) => i + 1), datasets: [{ data: daily, backgroundColor: '#2b5aa6', borderRadius: 6, borderSkipped: false }] },
            options: { plugins: { legend: { display: false } }, scales: scales() } });
        mk('c3', { type: 'doughnut', data: { labels: catLabels, datasets: [{ data: catVals, backgroundColor: PAL, borderWidth: 0 }] },
            options: { cutout: '68%', plugins: { legend: { display: true, position: 'bottom', labels: { color: dark() ? '#9fb0cc' : '#64748b' } } } } });
        mk('c4', { type: 'bar', data: { labels: cmp.map((x) => x.label), datasets: [{ data: cmp.map((x) => x.total),
            backgroundColor: cmp.map((_, i) => i === cmp.length - 1 ? '#2b5aa6' : '#b9cdec'), borderRadius: 10, borderSkipped: false }] },
            options: { plugins: { legend: { display: false } }, scales: scales() } });
        drawPrice();
    }
    draw();
    addEventListener('themechange', draw);
});
</script>
@endpush
