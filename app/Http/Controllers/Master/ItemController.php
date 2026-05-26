<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $items = Item::query()
            ->with(['category', 'unit'])
            ->when($request->search, fn ($q, $search) =>
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%")
            )
            ->when($request->category_id, fn ($q, $cat) => $q->where('category_id', $cat))
            ->when($request->status !== null && $request->status !== '', fn ($q) =>
                $q->where('is_active', $request->boolean('status'))
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::where('is_active', true)->get(['id', 'nama']);

        return Inertia::render('Master/Items/Index', [
            'items' => $items,
            'categories' => $categories,
            'filters' => $request->only('search', 'category_id', 'status'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Master/Items/Form', [
            'categories' => Category::where('is_active', true)->get(['id', 'nama']),
            'units' => Unit::where('is_active', true)->get(['id', 'nama', 'singkatan']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|unique:items,kode|max:50',
            'nama' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'unit_id' => 'required|exists:units,id',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'stok_minimum' => 'integer|min:0',
            'stok_maksimum' => 'integer|min:0',
            'berat' => 'nullable|numeric|min:0',
            'dimensi' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        Item::create($validated);

        return redirect()->route('master.items.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item)
    {
        $item->load(['category', 'unit', 'stocks.warehouse']);

        return Inertia::render('Master/Items/Show', [
            'item' => $item,
        ]);
    }

    public function edit(Item $item)
    {
        return Inertia::render('Master/Items/Form', [
            'item' => $item,
            'categories' => Category::where('is_active', true)->get(['id', 'nama']),
            'units' => Unit::where('is_active', true)->get(['id', 'nama', 'singkatan']),
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:items,kode,' . $item->id,
            'nama' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'unit_id' => 'required|exists:units,id',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'stok_minimum' => 'integer|min:0',
            'stok_maksimum' => 'integer|min:0',
            'berat' => 'nullable|numeric|min:0',
            'dimensi' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $item->update($validated);

        return redirect()->route('master.items.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        if ($item->stocks()->where('qty', '>', 0)->exists()) {
            return back()->with('error', 'Barang tidak dapat dihapus karena masih memiliki stok.');
        }

        $item->delete();

        return redirect()->route('master.items.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
