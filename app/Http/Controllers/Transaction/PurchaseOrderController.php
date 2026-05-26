<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'warehouse', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_po', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/PurchaseOrders/Index', [
            'purchaseOrders' => $purchaseOrders,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create()
    {
        $suppliers = Supplier::where('status', 'aktif')->get(['id', 'nama', 'kode']);
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);
        $items = Item::where('is_active', true)->with('unit')->get(['id', 'nama', 'kode', 'unit_id', 'harga_beli']);

        return Inertia::render('Transaction/PurchaseOrders/Form', [
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'tanggal' => 'required|date',
            'tanggal_pengiriman' => 'nullable|date|after_or_equal:tanggal',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty_order' => 'required|integer|min:1',
            'items.*.harga_beli' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            // Generate PO Number
            // Prefix: PO-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "PO-{$year}-{$month}-";
            
            $lastPo = PurchaseOrder::where('no_po', 'like', "{$prefix}%")
                ->orderBy('no_po', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastPo) {
                $lastNumber = intval(substr($lastPo->no_po, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noPo = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Calculate total
            $total = collect($validated['items'])->reduce(function ($carry, $item) {
                return $carry + ($item['qty_order'] * $item['harga_beli']);
            }, 0);

            $purchaseOrder = PurchaseOrder::create([
                'no_po' => $noPo,
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'tanggal' => $validated['tanggal'],
                'tanggal_pengiriman' => $validated['tanggal_pengiriman'],
                'status' => 'draft',
                'total' => $total,
                'catatan' => $validated['catatan'],
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $poItem) {
                $itemObj = Item::findOrFail($poItem['item_id']);
                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'item_id' => $poItem['item_id'],
                    'qty_order' => $poItem['qty_order'],
                    'qty_received' => 0,
                    'unit_id' => $itemObj->unit_id,
                    'harga_beli' => $poItem['harga_beli'],
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.purchase-orders.index')
                ->with('success', 'Purchase Order berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Purchase Order: ' . $e->getMessage());
        }
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'warehouse', 'items.item.unit', 'items.unit', 'creator', 'approver']);

        return Inertia::render('Transaction/PurchaseOrders/Show', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return redirect()->route('transactions.purchase-orders.show', $purchaseOrder->id)
                ->with('error', 'Hanya PO berstatus Draft yang dapat diubah.');
        }

        $purchaseOrder->load('items');

        $suppliers = Supplier::where('status', 'aktif')->get(['id', 'nama', 'kode']);
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);
        $items = Item::where('is_active', true)->with('unit')->get(['id', 'nama', 'kode', 'unit_id', 'harga_beli']);

        return Inertia::render('Transaction/PurchaseOrders/Form', [
            'purchaseOrder' => $purchaseOrder,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'items' => $items,
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Hanya PO berstatus Draft yang dapat diperbarui.');
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'tanggal' => 'required|date',
            'tanggal_pengiriman' => 'nullable|date|after_or_equal:tanggal',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty_order' => 'required|integer|min:1',
            'items.*.harga_beli' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $total = collect($validated['items'])->reduce(function ($carry, $item) {
                return $carry + ($item['qty_order'] * $item['harga_beli']);
            }, 0);

            $purchaseOrder->update([
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'tanggal' => $validated['tanggal'],
                'tanggal_pengiriman' => $validated['tanggal_pengiriman'],
                'total' => $total,
                'catatan' => $validated['catatan'],
            ]);

            // Delete old items
            $purchaseOrder->items()->delete();

            // Insert new items
            foreach ($validated['items'] as $poItem) {
                $itemObj = Item::findOrFail($poItem['item_id']);
                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'item_id' => $poItem['item_id'],
                    'qty_order' => $poItem['qty_order'],
                    'qty_received' => 0,
                    'unit_id' => $itemObj->unit_id,
                    'harga_beli' => $poItem['harga_beli'],
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.purchase-orders.show', $purchaseOrder->id)
                ->with('success', 'Purchase Order berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui Purchase Order: ' . $e->getMessage());
        }
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Hanya PO berstatus Draft yang dapat dihapus.');
        }

        $purchaseOrder->delete();

        return redirect()->route('transactions.purchase-orders.index')
            ->with('success', 'Purchase Order berhasil dihapus.');
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Hanya PO berstatus Draft yang dapat disetujui.');
        }

        // Check if user is manager or super_admin
        // Simple role check based on Spatie permissions or string check
        $user = auth()->user();
        if (!$user->hasRole('super_admin') && !$user->hasRole('manager') && !$user->hasRole('admin')) {
            return back()->with('error', 'Hanya Manajer atau Admin yang memiliki otorisasi untuk menyetujui PO.');
        }

        $purchaseOrder->update([
            'status' => 'dikirim',
            'approved_by' => auth()->id(),
        ]);

        return redirect()->route('transactions.purchase-orders.show', $purchaseOrder->id)
            ->with('success', 'Purchase Order disetujui dan berstatus dikirim.');
    }
}
