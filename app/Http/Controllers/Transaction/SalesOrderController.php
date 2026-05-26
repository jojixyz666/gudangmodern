<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Item;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SalesOrderController extends Controller
{
    public function index(Request $request)
    {
        $salesOrders = SalesOrder::query()
            ->with(['customer', 'warehouse', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_so', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/SalesOrders/Index', [
            'salesOrders' => $salesOrders,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create()
    {
        $customers = Customer::where('status', 'aktif')->get(['id', 'nama', 'kode', 'alamat']);
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);
        
        // Get active items along with their total stock levels across ALL warehouses
        $items = Item::where('is_active', true)
            ->with('unit')
            ->get(['id', 'nama', 'kode', 'unit_id', 'harga_jual'])
            ->map(function ($item) {
                $item->total_stock = Stock::where('item_id', $item->id)->sum('qty');
                return $item;
            });

        return Inertia::render('Transaction/SalesOrders/Form', [
            'customers' => $customers,
            'warehouses' => $warehouses,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'tanggal' => 'required|date',
            'alamat_pengiriman' => 'nullable|string',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty_order' => 'required|integer|min:1',
            'items.*.harga_jual' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            // Calculate total
            $total = collect($validated['items'])->reduce(function ($carry, $item) {
                return $carry + ($item['qty_order'] * $item['harga_jual']);
            }, 0);

            // Generate SO number: SO-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "SO-{$year}-{$month}-";

            $lastSo = SalesOrder::where('no_so', 'like', "{$prefix}%")
                ->orderBy('no_so', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastSo) {
                $lastNumber = intval(substr($lastSo->no_so, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noSo = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            $salesOrder = SalesOrder::create([
                'no_so' => $noSo,
                'customer_id' => $validated['customer_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'tanggal' => $validated['tanggal'],
                'alamat_pengiriman' => $validated['alamat_pengiriman'],
                'status' => 'draft',
                'total' => $total,
                'catatan' => $validated['catatan'],
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $soItem) {
                $itemObj = Item::findOrFail($soItem['item_id']);
                SalesOrderItem::create([
                    'sales_order_id' => $salesOrder->id,
                    'item_id' => $soItem['item_id'],
                    'qty_order' => $soItem['qty_order'],
                    'qty_sent' => 0,
                    'unit_id' => $itemObj->unit_id,
                    'harga_jual' => $soItem['harga_jual'],
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.sales-orders.index')
                ->with('success', 'Sales Order berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Sales Order: ' . $e->getMessage());
        }
    }

    public function show(SalesOrder $salesOrder)
    {
        $salesOrder->load(['customer', 'warehouse', 'items.item.unit', 'items.unit', 'creator', 'approver']);

        return Inertia::render('Transaction/SalesOrders/Show', [
            'salesOrder' => $salesOrder,
        ]);
    }

    public function approve(SalesOrder $salesOrder)
    {
        if ($salesOrder->status !== 'draft') {
            return back()->with('error', 'Hanya SO berstatus Draft yang dapat disetujui.');
        }

        $user = auth()->user();
        if (!$user->hasRole('super_admin') && !$user->hasRole('manager') && !$user->hasRole('admin')) {
            return back()->with('error', 'Hanya Manajer atau Admin yang memiliki otorisasi untuk menyetujui SO.');
        }

        // Validate stock availability in the selected warehouse before approving
        foreach ($salesOrder->items as $item) {
            $availableStock = Stock::where('item_id', $item->item_id)
                ->where('warehouse_id', $salesOrder->warehouse_id)
                ->sum('qty');

            if ($availableStock < $item->qty_order) {
                return back()->with('error', "Persetujuan gagal. Stok barang '{$item->item->nama}' di gudang terpilih tidak mencukupi. Dibutuhkan: {$item->qty_order}, Tersedia: {$availableStock}");
            }
        }

        $salesOrder->update([
            'status' => 'disetujui',
            'approved_by' => auth()->id(),
        ]);

        return redirect()->route('transactions.sales-orders.show', $salesOrder->id)
            ->with('success', 'Sales Order berhasil disetujui.');
    }
}
