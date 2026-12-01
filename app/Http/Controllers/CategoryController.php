<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\TransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:categories,name']]);

        Category::create(['name' => trim($data['name']), 'sort_order' => (int) Category::max('sort_order') + 1]);

        return back()->with('ok', 'Kategori ditambahkan.')->with('open_cat', true);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $old = $category->name;
        $category->update(['name' => trim($data['name'])]);

        // Riwayat transaksi ikut memakai nama kategori baru agar laporan tidak terpecah.
        TransactionItem::where('category_name', $old)->update(['category_name' => $category->name]);

        return back()->with('ok', 'Nama kategori diperbarui.')->with('open_cat', true);
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('warn', 'Kategori masih berisi barang, tidak bisa dihapus.')->with('open_cat', true);
        }

        $category->delete();

        return back()->with('ok', 'Kategori dihapus.')->with('open_cat', true);
    }
}
