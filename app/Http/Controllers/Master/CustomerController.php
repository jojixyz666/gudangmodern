<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->search, fn ($q, $search) =>
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%")
                  ->orWhere('kota', 'like', "%{$search}%")
            )
            ->when($request->tipe, fn ($q, $tipe) => $q->where('tipe', $tipe))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only('search', 'tipe', 'status'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Master/Customers/Form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|unique:customers,kode|max:50',
            'nama' => 'required|string|max:255',
            'kontak_person' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string',
            'kota' => 'nullable|string|max:100',
            'npwp' => 'nullable|string|max:30',
            'tipe' => 'in:retail,grosir,distributor',
            'status' => 'in:aktif,nonaktif',
        ]);

        Customer::create($validated);

        return redirect()->route('master.customers.index')
            ->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return Inertia::render('Master/Customers/Form', [
            'customer' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:customers,kode,' . $customer->id,
            'nama' => 'required|string|max:255',
            'kontak_person' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string',
            'kota' => 'nullable|string|max:100',
            'npwp' => 'nullable|string|max:30',
            'tipe' => 'in:retail,grosir,distributor',
            'status' => 'in:aktif,nonaktif',
        ]);

        $customer->update($validated);

        return redirect()->route('master.customers.index')
            ->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('master.customers.index')
            ->with('success', 'Pelanggan berhasil dihapus.');
    }
}
