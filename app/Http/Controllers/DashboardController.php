<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();
        $month = Transaction::with('items')
            ->whereBetween('shopped_on', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->orderBy('shopped_on')
            ->get();

        $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $previous = (float) Transaction::whereBetween('shopped_on', [$prevStart->toDateString(), $prevStart->copy()->endOfMonth()->toDateString()])->sum('total');

        $total = (float) $month->sum('total');
        $pct = $previous > 0 ? (int) round(($total - $previous) / $previous * 100) : 0;
        $itemCount = $month->sum(fn ($t) => $t->items->count());

        // Pengeluaran kumulatif per hari (tanggal 1 s.d. hari ini)
        $daily = array_fill(1, $now->day, 0.0);
        foreach ($month as $t) {
            $daily[$t->shopped_on->day] += $t->total;
        }
        $run = 0.0;
        $cumData = [];
        foreach ($daily as $v) {
            $run += $v;
            $cumData[] = $run;
        }
        $cumLabels = array_keys($daily);

        $categories = $month->flatMap(fn ($t) => $t->items)
            ->groupBy('category_name')
            ->map(fn ($g) => (float) $g->sum('subtotal'))
            ->sortDesc();

        $recent = Transaction::with('user')->withCount('items')
            ->orderByDesc('shopped_on')->orderByDesc('id')->limit(4)->get();

        return view('dashboard', [
            'monthLabel' => $now->translatedFormat('F Y'),
            'total' => $total,
            'pct' => $pct,
            'txCount' => $month->count(),
            'itemCount' => $itemCount,
            'cumLabels' => $cumLabels,
            'cumData' => $cumData,
            'categories' => $categories,
            'recent' => $recent,
        ]);
    }
}
