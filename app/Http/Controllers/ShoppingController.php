<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Support\Fmt;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShoppingController extends Controller
{
    public function create(): View
    {
        return $this->form(null);
    }

    public function edit(Transaction $transaction): View
    {
        return $this->form($transaction->load('items'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);

        $tx = DB::transaction(function () use ($data) {
            $tx = Transaction::create(['user_id' => $data['user_id'], 'shopped_on' => $data['shopped_on'], 'total' => 0]);
            $this->persist($tx, $data['lines']);

            return $tx;
        });

        $pesan = 'Tersimpan: '.$tx->items()->count().' barang · '.Fmt::rp($tx->total);

        // Halaman belanja mengirim lewat fetch agar bisa menampung mode offline.
        // Pesan dikirim di JSON saja agar toast tidak tampil dua kali setelah pindah halaman.
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $pesan, 'redirect' => route('riwayat')]);
        }

        return redirect()->route('riwayat')->with('ok', $pesan);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($transaction, $data) {
            $transaction->update(['user_id' => $data['user_id'], 'shopped_on' => $data['shopped_on']]);
            $this->persist($transaction, $data['lines']);
        });

        return redirect()->route('riwayat')->with('ok', 'Diperbarui: '.$transaction->items()->count().' barang · '.Fmt::rp($transaction->total));
    }

    /**
     * Terima antrean belanja yang dicatat saat offline.
     * Setiap entri membawa uuid dari perangkat sehingga pengiriman ulang tidak membuat duplikat.
     */
    public function syncOffline(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entries' => ['required', 'array', 'min:1', 'max:50'],
            'entries.*.uuid' => ['required', 'uuid'],
            'entries.*.shopped_on' => ['required', 'date'],
            'entries.*.user_id' => ['required', 'exists:users,id'],
            'entries.*.lines' => ['required', 'array', 'min:1'],
            'entries.*.lines.*.item_id' => ['required', 'integer'],
            'entries.*.lines.*.qty' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'entries.*.lines.*.price' => ['required', 'numeric', 'min:0', 'max:99999999999'],
        ]);

        $saved = 0;
        $duplicate = 0;
        $rejected = [];

        foreach ($data['entries'] as $entry) {
            if (Transaction::where('client_uuid', $entry['uuid'])->exists()) {
                $duplicate++;

                continue;
            }

            $ids = array_map('intval', array_column($entry['lines'], 'item_id'));
            if (Item::whereIn('id', $ids)->count() !== count(array_unique($ids))) {
                $rejected[] = ['uuid' => $entry['uuid'], 'message' => 'Ada barang yang sudah tidak tersedia.'];

                continue;
            }

            try {
                DB::transaction(function () use ($entry) {
                    $tx = Transaction::create([
                        'client_uuid' => $entry['uuid'],
                        'user_id' => $entry['user_id'],
                        'shopped_on' => $entry['shopped_on'],
                        'total' => 0,
                    ]);

                    $lines = collect($entry['lines'])->keyBy('item_id')
                        ->map(fn ($line) => ['qty' => $line['qty'], 'price' => $line['price']])->all();

                    $this->persist($tx, $lines);
                });
            } catch (QueryException) {
                // Kiriman ganda yang berbarengan: sudah tersimpan, anggap berhasil.
                $duplicate++;

                continue;
            }

            $saved++;
        }

        return response()->json([
            'saved' => $saved,
            'duplicate' => $duplicate,
            'rejected' => $rejected,
        ]);
    }

    /** Tambah barang baru dari halaman Belanja (AJAX). Mengembalikan HTML baris barang. */
    public function quickItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'default_qty' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['required', 'string', 'max:20'],
        ]);

        if (Item::where('category_id', $data['category_id'])->where('name', trim($data['name']))->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama sudah ada di kategori ini.']);
        }

        $item = Item::create([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'default_qty' => ((float) ($data['default_qty'] ?? 0)) > 0 ? $data['default_qty'] : null,
            'unit' => $data['unit'],
            'is_active' => true,
        ]);

        return response()->json([
            'id' => $item->id,
            'category_id' => $item->category_id,
            'html' => view('shop._row', ['item' => $item, 'line' => null, 'lastPrice' => null])->render(),
        ]);
    }

    private function form(?Transaction $tx): View
    {
        $lines = $tx ? $tx->items->whereNotNull('item_id')->keyBy('item_id') : collect();

        // Setelah validasi gagal, pulihkan isian terakhir.
        if ($old = old('lines')) {
            $lines = collect($old)->map(fn ($l) => (object) ['qty' => $l['qty'] ?? 1, 'price' => $l['price'] ?? 0]);
        }

        $categories = Category::orderBy('sort_order')->orderBy('name')->get();
        $items = Item::where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $lines->keys()->all()))
            ->orderBy('name')->get()->groupBy('category_id');

        // Harga terakhir tiap barang, dipakai sebagai harga awal saat barang dicentang.
        $lastPrice = TransactionItem::whereNotNull('item_id')->orderByDesc('id')->get(['item_id', 'price'])
            ->unique('item_id')->pluck('price', 'item_id');

        return view('shop.form', [
            'tx' => $tx,
            'lines' => $lines,
            'categories' => $categories,
            'items' => $items,
            'lastPrice' => $lastPrice,
            'users' => User::orderBy('id')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'shopped_on' => ['required', 'date'],
            'user_id' => ['required', 'exists:users,id'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.qty' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'lines.*.price' => ['required', 'numeric', 'min:0', 'max:99999999999'],
        ]);

        $ids = array_map('intval', array_keys($data['lines']));
        if (Item::whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['lines' => 'Ada barang yang tidak valid.']);
        }

        return $data;
    }

    /** Ganti seluruh baris transaksi dengan snapshot terbaru lalu hitung ulang total. */
    private function persist(Transaction $tx, array $lines): void
    {
        $items = Item::with('category')->whereIn('id', array_keys($lines))->get()->keyBy('id');

        $tx->items()->delete();
        $total = 0;

        foreach ($lines as $id => $line) {
            $item = $items->get((int) $id);
            $subtotal = round((float) $line['qty'] * (float) $line['price'], 2);
            $total += $subtotal;

            $tx->items()->create([
                'item_id' => $item->id,
                'name' => $item->name,
                'category_name' => $item->category->name,
                'qty' => $line['qty'],
                'unit' => $item->unit,
                'price' => $line['price'],
                'subtotal' => $subtotal,
            ]);
        }

        $tx->update(['total' => $total]);
    }
}
