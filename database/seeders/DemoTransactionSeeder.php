<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data contoh agar Dashboard & Laporan langsung terisi. Hapus dari DatabaseSeeder jika tidak diperlukan. */
class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (Transaction::query()->exists()) {
            return;
        }

        // [berapa hari lalu, pencatat, [[barang, jumlah, harga satuan], ...]]
        $spec = [
            [3, 'istri', [['Minyak goreng 2L', 3, 39000], ['Royco ayam', 4, 1500], ['Royco Sapi', 2, 1500], ['Saos Tomat', 1, 12500], ['Kopi Papa', 2, 9500]]],
            [9, 'suami', [['Sunlight 1500ml', 1, 26500], ['Downy', 2, 14500], ['Pepsodent', 1, 13500], ['Shampoo Zinc', 3, 22000], ['Tissue basah kecil', 1, 7500]]],
            [16, 'istri', [['Nyam-nyam strawberry', 2, 5500], ['Twister kemasan kecil', 5, 3500], ['Susu Ultra Strawberry Mimi', 4, 6500], ['Roti tawar', 2, 16500], ['Yupi', 2, 8000]]],
            [33, 'istri', [['Minyak goreng 2L', 3, 38000], ['Tepung terigu Lencana Merah', 2, 13000], ['Tepung beras', 2, 8500], ['Royco ayam', 4, 1500], ['Rapika', 4, 6000]]],
            [41, 'suami', [['Sunlight 1500ml', 1, 25500], ['So Soft Pink', 3, 12500], ['Conditioner', 4, 17500], ['Krim Ekonomi', 6, 3500]]],
            [63, 'istri', [['Minyak goreng 2L', 3, 36500], ['Susu Ultra Strawberry Mimi', 4, 6000], ['Fruita gummy', 4, 3000], ['Kopi Papa', 2, 9000], ['Downy', 2, 14000]]],
            [72, 'suami', [['Sunlight 1500ml', 1, 25000], ['Pepsodent', 1, 13000], ['Roti tawar', 2, 16000], ['Saos Sambel', 1, 11500]]],
            [95, 'istri', [['Minyak goreng 2L', 3, 36000], ['Rapika', 4, 5500], ['Chic-choc', 2, 2500], ['Royco Sapi', 2, 1500]]],
        ];

        foreach ($spec as [$daysAgo, $username, $lines]) {
            $user = User::where('username', $username)->firstOrFail();
            $tx = Transaction::create([
                'user_id' => $user->id,
                'shopped_on' => now()->subDays($daysAgo)->toDateString(),
                'total' => 0,
            ]);

            $total = 0;
            foreach ($lines as [$name, $qty, $price]) {
                $item = Item::with('category')->where('name', $name)->firstOrFail();
                $subtotal = $qty * $price;
                $total += $subtotal;

                $tx->items()->create([
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'category_name' => $item->category->name,
                    'qty' => $qty,
                    'unit' => $item->unit,
                    'price' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            $tx->update(['total' => $total]);
        }
    }
}
