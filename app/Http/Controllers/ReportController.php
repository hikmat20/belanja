<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $months = Transaction::orderByDesc('shopped_on')->pluck('shopped_on')
            ->map(fn ($d) => $d->format('Y-m'))->unique()->values();

        $start = $this->resolveMonth($request);
        $month = $start->format('Y-m');
        $sum = fn (Carbon $from) => (float) Transaction::whereBetween('shopped_on', [$from->toDateString(), $from->copy()->endOfMonth()->toDateString()])->sum('total');

        $tx = Transaction::with('items')
            ->whereBetween('shopped_on', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->get();

        $total = (float) $tx->sum('total');
        $previous = $sum($start->copy()->subMonthNoOverflow());
        $pct = $previous > 0 ? (int) round(($total - $previous) / $previous * 100) : 0;

        $daily = array_fill(0, $start->daysInMonth, 0.0);
        foreach ($tx as $t) {
            $daily[$t->shopped_on->day - 1] += $t->total;
        }

        $categories = $tx->flatMap(fn ($t) => $t->items)->groupBy('category_name')
            ->map(fn ($g) => (float) $g->sum('subtotal'))->sortDesc();

        $compare = [];
        for ($i = 3; $i >= 0; $i--) {
            $s = $start->copy()->subMonthsNoOverflow($i);
            $compare[] = ['label' => $s->translatedFormat('M'), 'total' => $sum($s)];
        }

        $top = TransactionItem::selectRaw('name, COUNT(DISTINCT transaction_id) as freq')
            ->groupBy('name')->orderByDesc('freq')->orderBy('name')->limit(5)->get();

        // Riwayat harga per barang (semua waktu)
        $prices = TransactionItem::join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->orderBy('transactions.shopped_on')->orderBy('transaction_items.id')
            ->get(['transaction_items.name', 'transactions.shopped_on as d', 'transaction_items.price as p'])
            ->groupBy('name')
            ->map(fn ($g) => $g->map(fn ($x) => ['d' => Carbon::parse($x->d)->translatedFormat('j M'), 'p' => (float) $x->p])->values());
        $priceNames = $prices->sortByDesc(fn ($g) => $g->count())->keys();

        return view('reports.index', [
            'months' => $months,
            'month' => $month,
            'monthLabel' => $start->translatedFormat('F Y'),
            'total' => $total,
            'pct' => $pct,
            'daily' => $daily,
            'categories' => $categories,
            'compare' => $compare,
            'top' => $top,
            'prices' => $prices,
            'priceNames' => $priceNames,
        ]);
    }

    /**
     * Unduh rincian barang sebulan sebagai CSV (bisa langsung dibuka di Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $start = $this->resolveMonth($request);
        $rows = $this->itemRows($start);
        $filename = 'belanja-'.$start->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($out, ['Tanggal', 'Kategori', 'Barang', 'Qty', 'Satuan', 'Harga Satuan', 'Subtotal'], ';');

            foreach ($rows as $row) {
                fputcsv($out, [
                    Carbon::parse($row->shopped_on)->format('d/m/Y'),
                    self::cell($row->category_name),
                    self::cell($row->name),
                    self::decimal($row->qty),
                    self::cell($row->unit),
                    self::decimal($row->price),
                    self::decimal($row->subtotal),
                ], ';');
            }

            fputcsv($out, ['', '', '', '', '', 'Total', self::decimal($rows->sum('subtotal'))], ';');
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Halaman laporan ringkas yang siap dicetak atau disimpan sebagai PDF.
     */
    public function printReport(Request $request): View
    {
        $start = $this->resolveMonth($request);
        $end = $start->copy()->endOfMonth();

        $transactions = Transaction::with('user')->withCount('items')
            ->whereBetween('shopped_on', [$start->toDateString(), $end->toDateString()])
            ->orderBy('shopped_on')->orderBy('id')->get();

        $rows = $this->itemRows($start);

        $total = (float) $transactions->sum('total');
        $previous = (float) Transaction::whereBetween('shopped_on', [$start->copy()->subMonthNoOverflow()->toDateString(), $start->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()])->sum('total');

        return view('reports.print', [
            'month' => $start->format('Y-m'),
            'monthLabel' => $start->translatedFormat('F Y'),
            'transactions' => $transactions,
            'total' => $total,
            'count' => $transactions->count(),
            'average' => $transactions->isNotEmpty() ? $total / $transactions->count() : 0.0,
            'previous' => $previous,
            'pct' => $previous > 0 ? (int) round(($total - $previous) / $previous * 100) : 0,
            'categories' => $rows->groupBy('category_name')->map(fn ($g) => (float) $g->sum('subtotal'))->sortDesc(),
        ]);
    }

    private function resolveMonth(Request $request): Carbon
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? (string) $request->query('bulan') : now()->format('Y-m');

        return Carbon::parse($month.'-01')->startOfMonth();
    }

    /**
     * @return Collection<int, TransactionItem>
     */
    private function itemRows(Carbon $start): Collection
    {
        return TransactionItem::join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereBetween('transactions.shopped_on', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderBy('transactions.shopped_on')->orderBy('transaction_items.name')
            ->get(['transaction_items.*', 'transactions.shopped_on']);
    }

    /**
     * Sel teks yang aman dibuka di Excel: awali dengan kutip bila diawali
     * karakter yang bisa dibaca Excel sebagai awal formula (= + - @).
     */
    private static function cell(?string $value): string
    {
        $text = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }

    /**
     * Angka gaya Excel Indonesia: desimal koma, tanpa pemisah ribuan.
     */
    private static function decimal(float|int|string|null $value): string
    {
        $number = (float) $value;

        return number_format($number, fmod($number, 1.0) === 0.0 ? 0 : 2, ',', '');
    }
}
