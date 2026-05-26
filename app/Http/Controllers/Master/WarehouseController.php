<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Location;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::query()
            ->withCount('locations')
            ->when($request->search, fn ($q, $search) =>
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%")
                  ->orWhere('pic', 'like', "%{$search}%")
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Warehouses/Index', [
            'warehouses' => $warehouses,
            'filters' => $request->only('search'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Master/Warehouses/Form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|unique:warehouses,kode|max:50',
            'nama' => 'required|string|max:255',
            'pic' => 'nullable|string|max:255',
            'kapasitas' => 'nullable|integer|min:0',
            'alamat' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        Warehouse::create($validated);

        return redirect()->route('master.warehouses.index')
            ->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function show(Warehouse $warehouse)
    {
        $warehouse->load(['locations' => function ($query) {
            $query->latest();
        }]);

        return Inertia::render('Master/Warehouses/Show', [
            'warehouse' => $warehouse,
        ]);
    }

    public function edit(Warehouse $warehouse)
    {
        return Inertia::render('Master/Warehouses/Form', [
            'warehouse' => $warehouse,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:warehouses,kode,' . $warehouse->id,
            'nama' => 'required|string|max:255',
            'pic' => 'nullable|string|max:255',
            'kapasitas' => 'nullable|integer|min:0',
            'alamat' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $warehouse->update($validated);

        return redirect()->route('master.warehouses.index')
            ->with('success', 'Gudang berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse)
    {
        if ($warehouse->stocks()->where('qty', '>', 0)->exists()) {
            return back()->with('error', 'Gudang tidak dapat dihapus karena masih memiliki barang.');
        }

        $warehouse->delete();

        return redirect()->route('master.warehouses.index')
            ->with('success', 'Gudang berhasil dihapus.');
    }

    // Locations handling
    public function storeLocation(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'zona' => 'required|string|max:50',
            'rak' => 'required|string|max:50',
            'kolom' => 'nullable|string|max:50',
            'baris' => 'nullable|string|max:50',
            'kapasitas' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $warehouse->locations()->create($validated);

        return back()->with('success', 'Lokasi Rak berhasil ditambahkan.');
    }

    public function updateLocation(Request $request, Location $location)
    {
        $validated = $request->validate([
            'zona' => 'required|string|max:50',
            'rak' => 'required|string|max:50',
            'kolom' => 'nullable|string|max:50',
            'baris' => 'nullable|string|max:50',
            'kapasitas' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $location->update($validated);

        return back()->with('success', 'Lokasi Rak berhasil diperbarui.');
    }

    public function destroyLocation(Location $location)
    {
        // check if location has stocks
        // Assuming Location has relation with stocks, or stock table has location_id. Let's see: yes, stock table has location_id
        // Let's check App\Models\Stock model first to see if it has location relations. But we can just use the table direct check if needed or Eloquent.
        // Wait, does Stock have a model? Yes, we saw Stock model in walkthrough: "Stock"
        // Let's assume location can be deleted if no active stock has this location_id and qty > 0.
        // Let's do a quick count in stocks table or using the model.
        $hasStock = \DB::table('stocks')->where('location_id', $location->id)->where('qty', '>', 0)->exists();
        if ($hasStock) {
            return back()->with('error', 'Lokasi tidak dapat dihapus karena masih ada stok di lokasi ini.');
        }

        $location->delete();

        return back()->with('success', 'Lokasi Rak berhasil dihapus.');
    }
}
