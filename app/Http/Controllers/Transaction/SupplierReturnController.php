<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Supplier;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SupplierReturnController extends Controller
{
    public function index(Request $request)
    {
        $supplierReturns = SupplierReturn::query()
            ->with(['goodsReceipt', 'supplier', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_retur', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/SupplierReturns/Index', [
            'supplierReturns' => $supplierReturns,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $activeGrs = GoodsReceipt::where('status', 'dikonfirmasi')
            ->with(['purchaseOrder.supplier', 'warehouse'])
            ->get(['id', 'no_gr', 'purchase_order_id', 'warehouse_id']);

        $selectedGr = null;
        $suppliers = Supplier::where('status', 'aktif')->get(['id', 'nama', 'kode']);

        if ($request->goods_receipt_id) {
            $selectedGr = GoodsReceipt::with(['items.item.unit', 'items.location', 'purchaseOrder.supplier', 'warehouse'])
                ->findOrFail($request->goods_receipt_id);
        }

        return Inertia::render('Transaction/SupplierReturns/Form', [
            'activeGrs' => $activeGrs,
            'selectedGr' => $selectedGr,
            'suppliers' => $suppliers,
            'grId' => $request->goods_receipt_id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'goods_receipt_id' => 'nullable|exists:goods_receipts,id',
            'tanggal' => 'required|date',
            'alasan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.location_id' => 'required|exists:locations,id',
            'items.*.catatan' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $gr = null;
            $warehouseId = null;

            if ($validated['goods_receipt_id']) {
                $gr = GoodsReceipt::findOrFail($validated['goods_receipt_id']);
                $warehouseId = $gr->warehouse_id;
            } else {
                // If direct return without GR, pick the first active warehouse or fail
                $firstWarehouse = Warehouse::where('is_active', true)->first();
                if (!$firstWarehouse) {
                    throw new \Exception('Tidak ada gudang aktif untuk memproses pengembalian barang.');
                }
                $warehouseId = $firstWarehouse->id;
            }

            // Generate Return Number
            // Prefix: RS-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "RS-{$year}-{$month}-";
            
            $lastRs = SupplierReturn::where('no_retur', 'like', "{$prefix}%")
                ->orderBy('no_retur', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastRs) {
                $lastNumber = intval(substr($lastRs->no_retur, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noRetur = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Return
            $supplierReturn = SupplierReturn::create([
                'no_retur' => $noRetur,
                'goods_receipt_id' => $validated['goods_receipt_id'],
                'supplier_id' => $validated['supplier_id'],
                'tanggal' => $validated['tanggal'],
                'alasan' => $validated['alasan'],
                'status' => 'selesai',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                // Check stock availability
                $stock = Stock::where('item_id', $itemData['item_id'])
                    ->where('warehouse_id', $warehouseId)
                    ->where('location_id', $itemData['location_id'])
                    ->first();

                if (!$stock || $stock->qty < $itemData['qty']) {
                    $itemName = \App\Models\Item::find($itemData['item_id'])->nama;
                    throw new \Exception("Stok tidak mencukupi untuk retur barang '{$itemName}' di lokasi terpilih. Stok tersedia: " . ($stock ? $stock->qty : 0));
                }

                // Create Return Item
                SupplierReturnItem::create([
                    'supplier_return_id' => $supplierReturn->id,
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'unit_id' => $itemData['unit_id'],
                    'catatan' => $itemData['catatan'] ?? null,
                ]);

                // Decrement Stock
                $stock->decrement('qty', $itemData['qty']);

                // Fetch new total item balance across ALL locations/warehouses
                $totalBalance = Stock::where('item_id', $itemData['item_id'])->sum('qty');

                // Record Stock Movement
                StockMovement::create([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $warehouseId,
                    'type' => 'out',
                    'reference_type' => SupplierReturn::class,
                    'reference_id' => $supplierReturn->id,
                    'qty_in' => 0,
                    'qty_out' => $itemData['qty'],
                    'qty_balance' => $totalBalance,
                    'unit_id' => $itemData['unit_id'],
                    'harga' => 0, // Reference price can be set to 0 or original GR price if available
                    'batch' => null,
                    'expired_at' => null,
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.supplier-returns.index')
                ->with('success', 'Retur barang ke supplier berhasil dikonfirmasi dan stok telah dikurangi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses retur barang: ' . $e->getMessage());
        }
    }

    public function show(SupplierReturn $supplierReturn)
    {
        $supplierReturn->load([
            'goodsReceipt',
            'supplier',
            'creator',
            'items.item.unit',
            'items.unit',
        ]);

        return Inertia::render('Transaction/SupplierReturns/Show', [
            'supplierReturn' => $supplierReturn,
        ]);
    }
}
