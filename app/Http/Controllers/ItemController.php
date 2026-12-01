<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('items')->orderBy('sort_order')->orderBy('name')->get();
        $items = Item::orderBy('name')->get()->groupBy('category_id');

        return view('items.index', compact('categories', 'items'));
    }

    public function store(Request $request): RedirectResponse
    {
        Item::create($this->data($request));

        return back()->with('ok', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $item->update($this->data($request, $item));

        return back()->with('ok', 'Barang berhasil diperbarui.');
    }

    public function toggle(Item $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);

        return back()->with('ok', $item->is_active ? 'Barang diaktifkan.' : 'Barang dinonaktifkan.');
    }

    private function data(Request $request, ?Item $item = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('items', 'name')->where('category_id', $request->input('category_id'))->ignore($item?->id),
            ],
            'category_id' => ['required', 'exists:categories,id'],
            'default_qty' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['required', 'string', 'max:20'],
        ]);

        $data['name'] = trim($data['name']);
        $data['default_qty'] = ((float) ($data['default_qty'] ?? 0)) > 0 ? $data['default_qty'] : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
