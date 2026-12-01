<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, jumlah default (null = belum ditentukan), satuan]
        $data = [
            'Sabun Persabunan' => [
                ['Sunlight 1500ml', 1, 'botol'], ['Kilau Nipis', 2, 'pcs'], ['Rapika', 4, 'pcs'],
                ['Sabun mandi batang', null, 'pcs'], ['Pepsodent', 1, 'pcs'], ['Krim Ekonomi', 6, 'pcs'],
                ['Downy', 2, 'pcs'], ['So Soft Pink', 3, 'pcs'], ['Shampoo Zinc', 3, 'pcs'],
                ['Conditioner', 4, 'pcs'], ['Tissue kering', null, 'pack'], ['Tissue basah kecil', 1, 'pack'],
            ],
            'Dapur' => [
                ['Minyak goreng 2L', 3, 'pcs'], ['Saos Sambel', null, 'botol'], ['Saos Tomat', null, 'botol'],
                ['Saori', null, 'botol'], ['Royco ayam', 4, 'pcs'], ['Royco Sapi', 2, 'pcs'],
                ['Syrup Marjan Cocopandan', null, 'botol'], ['Tepung terigu Lencana Merah', null, 'kg'],
                ['Tepung beras', null, 'pack'], ['Tepung Kobe serbaguna', null, 'pack'], ['Kopi Papa', null, 'pack'],
            ],
            'Jajanan Anak' => [
                ['Nyam-nyam strawberry', 2, 'pcs'], ['Twister kemasan kecil', 5, 'pcs'], ['Better kemasan kecil', 1, 'pcs'],
                ['Fruita gummy', 4, 'pcs'], ['Yupi', 2, 'pcs'], ['Chic-choc', 2, 'pcs'],
                ['Susu Ultra Strawberry Mimi', 4, 'pcs'], ['Roti tawar', null, 'pack'], ['Susu Ultra Milk', null, 'pcs'],
            ],
        ];

        $order = 0;
        foreach ($data as $categoryName => $items) {
            $category = Category::updateOrCreate(['name' => $categoryName], ['sort_order' => ++$order]);

            foreach ($items as [$name, $qty, $unit]) {
                Item::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    ['default_qty' => $qty, 'unit' => $unit, 'is_active' => true],
                );
            }
        }
    }
}
