<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $units = Unit::query()
            ->when($request->search, fn ($q, $search) =>
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('singkatan', 'like', "%{$search}%")
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Units/Index', [
            'units' => $units,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'singkatan' => 'required|string|max:20',
            'is_active' => 'boolean',
        ]);

        Unit::create($validated);

        return redirect()->route('master.units.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'singkatan' => 'required|string|max:20',
            'is_active' => 'boolean',
        ]);

        $unit->update($validated);

        return redirect()->route('master.units.index')
            ->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit)
    {
        $unit->delete();
        return redirect()->route('master.units.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }
}
