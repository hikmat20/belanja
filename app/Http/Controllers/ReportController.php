<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $months = Transaction::orderByDesc('shopped_on')->pluck('shopped_on')
            ->map(fn ($d) => $d->format('Y-m'))->unique()->values();

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $start = Carbon::parse($month.'-01')->startOfMonth();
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
}
