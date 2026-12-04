<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan {{ $monthLabel }} — Belanja Keluarga</title>
    <style>
        :root { --navy: #1f2a3d; --ink: #0f172a; --mut: #64748b; --line: #e2e8f0; --green: #0f766e; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef2f7; color: var(--ink);
               font-family: ui-sans-serif, system-ui, "Segoe UI", Roboto, Arial, sans-serif;
               font-size: 12pt; line-height: 1.45; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .toolbar { position: sticky; top: 0; display: flex; gap: 10px; justify-content: space-between; align-items: center;
                   padding: 12px 16px; background: #fff; border-bottom: 1px solid var(--line); }
        .toolbar a, .toolbar button { font: inherit; font-size: 11pt; font-weight: 600; text-decoration: none; cursor: pointer;
                   border-radius: 12px; padding: 9px 16px; border: 1px solid var(--line); background: #fff; color: var(--ink); }
        .toolbar button { background: var(--navy); border-color: var(--navy); color: #fff; }
        .sheet { max-width: 780px; margin: 20px auto; background: #fff; padding: 28px 32px 36px;
                 border-radius: 18px; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); }
        .brand { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
                 border-bottom: 3px solid var(--navy); padding-bottom: 14px; }
        .brand small { display: block; text-transform: uppercase; letter-spacing: .14em; font-size: 8pt;
                       font-weight: 700; color: var(--green); }
        .brand h1 { margin: 4px 0 2px; font-size: 20pt; letter-spacing: -.02em; }
        .brand p { margin: 0; color: var(--mut); font-size: 10.5pt; }
        .brand .stamp { text-align: right; font-size: 9pt; color: var(--mut); white-space: nowrap; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 18px 0 22px; }
        .stat { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; }
        .stat span { display: block; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .08em; color: var(--mut); }
        .stat b { display: block; margin-top: 4px; font-size: 12.5pt; font-variant-numeric: tabular-nums; }
        h2 { font-size: 11pt; text-transform: uppercase; letter-spacing: .09em; color: var(--navy);
             margin: 22px 0 8px; padding-bottom: 5px; border-bottom: 1px solid var(--line); }
        table { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        th { text-align: left; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .06em;
             color: var(--mut); padding: 6px 8px; border-bottom: 1px solid var(--line); }
        td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        tfoot td { font-weight: 700; border-top: 2px solid var(--navy); border-bottom: 0; padding-top: 9px; }
        .bar { height: 6px; border-radius: 99px; background: #eef2f7; margin-top: 5px; overflow: hidden; }
        .bar i { display: block; height: 100%; border-radius: 99px; background: var(--green); }
        .note { margin-top: 26px; padding-top: 10px; border-top: 1px dashed var(--line);
                font-size: 8.5pt; color: var(--mut); display: flex; justify-content: space-between; gap: 12px; }
        .empty { padding: 14px 0; color: var(--mut); }
        @page { size: A4; margin: 14mm; }
        @media print {
            body { background: #fff; font-size: 10.5pt; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; max-width: none; border-radius: 0; box-shadow: none; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('laporan', ['bulan' => $month]) }}">← Kembali ke laporan</a>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <main class="sheet">
        <header class="brand">
            <div>
                <small>Belanja Keluarga</small>
                <h1>Laporan Belanja</h1>
                <p>Periode {{ $monthLabel }}</p>
            </div>
            <div class="stamp">
                Dicetak<br>{{ now()->translatedFormat('j F Y') }}
            </div>
        </header>

        <section class="stats">
            <div class="stat"><span>Total</span><b>@rp($total)</b></div>
            <div class="stat"><span>Transaksi</span><b>{{ $count }}×</b></div>
            <div class="stat"><span>Rata-rata</span><b>@rp($average)</b></div>
            <div class="stat">
                <span>Bulan lalu</span>
                <b>@rp($previous) @if ($previous > 0)({{ $pct > 0 ? '+' : '' }}{{ $pct }}%)@endif</b>
            </div>
        </section>

        <h2>Pengeluaran per Kategori</h2>
        @if ($categories->isEmpty())
            <p class="empty">Belum ada belanja pada periode ini.</p>
        @else
            <table>
                <thead><tr><th>Kategori</th><th class="num">Total</th><th class="num">Porsi</th></tr></thead>
                <tbody>
                @foreach ($categories as $name => $amount)
                    @php($share = $total > 0 ? $amount / $total * 100 : 0)
                    <tr>
                        <td>{{ $name }}<div class="bar"><i style="width: {{ round($share, 1) }}%"></i></div></td>
                        <td class="num">@rp($amount)</td>
                        <td class="num">{{ number_format($share, 1, ',', '.') }}%</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><td>Total</td><td class="num">@rp($total)</td><td class="num">100%</td></tr></tfoot>
            </table>
        @endif

        <h2>Daftar Transaksi</h2>
        @if ($transactions->isEmpty())
            <p class="empty">Belum ada transaksi pada periode ini.</p>
        @else
            <table>
                <thead><tr><th>#</th><th>Tanggal</th><th>Dicatat oleh</th><th class="num">Barang</th><th class="num">Total</th></tr></thead>
                <tbody>
                @foreach ($transactions as $tx)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $tx->shopped_on->translatedFormat('j M Y') }}</td>
                        <td>{{ $tx->user->name }}</td>
                        <td class="num">{{ $tx->items_count }} item</td>
                        <td class="num">@rp($tx->total)</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><td colspan="4">Total {{ $count }} transaksi</td><td class="num">@rp($total)</td></tr></tfoot>
            </table>
        @endif

        <div class="note">
            <span>Belanja Keluarga — laporan dibuat otomatis dari data transaksi.</span>
            <span>{{ $monthLabel }}</span>
        </div>
    </main>
</body>
</html>
