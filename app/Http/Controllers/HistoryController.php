<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : null;
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('tanggal')) ? $request->query('tanggal') : null;

        $transactions = Transaction::with(['user', 'items'])
            ->when($month, function ($query) use ($month) {
                $start = Carbon::parse($month.'-01');
                $query->whereBetween('shopped_on', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->when($date, fn ($query) => $query->whereDate('shopped_on', $date))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('items', fn ($i) => $i->where('name', 'like', "%{$q}%"));
                });
            })
            ->orderByDesc('shopped_on')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        $months = Transaction::orderByDesc('shopped_on')->pluck('shopped_on')
            ->map(fn ($d) => $d->format('Y-m'))->unique()->values();

        return view('history.index', compact('transactions', 'months', 'q', 'month', 'date'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete(); // baris barang ikut terhapus (cascade)

        return redirect()->route('riwayat')->with('ok', 'Transaksi berhasil dihapus.');
    }
}
