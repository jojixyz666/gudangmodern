<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Warehouse;
use App\Models\Location;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GoodsReceiptController extends Controller
{
    public function index(Request $request)
    {
        $goodsReceipts = GoodsReceipt::query()
            ->with(['purchaseOrder', 'warehouse', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_gr', 'like', "%{$search}%")
                  ->orWhereHas('purchaseOrder', fn ($query) => $query->where('no_po', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/GoodsReceipts/Index', [
            'goodsReceipts' => $goodsReceipts,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $activePos = PurchaseOrder::whereIn('status', ['dikirim', 'sebagian_diterima'])
            ->with(['supplier', 'warehouse'])
            ->get(['id', 'no_po', 'supplier_id', 'warehouse_id']);

        $selectedPo = null;
        $locations = [];

        if ($request->purchase_order_id) {
            $selectedPo = PurchaseOrder::with(['items.item.unit', 'items.unit', 'warehouse'])
                ->findOrFail($request->purchase_order_id);
            
            $locations = Location::where('warehouse_id', $selectedPo->warehouse_id)
                ->where('is_active', true)
                ->get(['id', 'zona', 'rak', 'kolom', 'baris']);
        }

        return Inertia::render('Transaction/GoodsReceipts/Form', [
            'activePos' => $activePos,
            'selectedPo' => $selectedPo,
            'locations' => $locations,
            'poId' => $request->purchase_order_id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty_received' => 'required|integer|min:0',
            'items.*.location_id' => 'required|exists:locations,id',
            'items.*.batch' => 'nullable|string|max:50',
            'items.*.expired_at' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            $po = PurchaseOrder::findOrFail($validated['purchase_order_id']);

            // Generate GR Number
            // Prefix: GR-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "GR-{$year}-{$month}-";
            
            $lastGr = GoodsReceipt::where('no_gr', 'like', "{$prefix}%")
                ->orderBy('no_gr', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastGr) {
                $lastNumber = intval(substr($lastGr->no_gr, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noGr = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Goods Receipt
            $goodsReceipt = GoodsReceipt::create([
                'no_gr' => $noGr,
                'purchase_order_id' => $po->id,
                'warehouse_id' => $po->warehouse_id,
                'tanggal' => $validated['tanggal'],
                'status' => 'dikonfirmasi', // Auto confirm to increase stock
                'catatan' => $validated['catatan'],
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                if ($itemData['qty_received'] <= 0) continue;

                $poItem = PurchaseOrderItem::findOrFail($itemData['purchase_order_item_id']);

                // Create Goods Receipt Item
                GoodsReceiptItem::create([
                    'goods_receipt_id' => $goodsReceipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $itemData['item_id'],
                    'qty_received' => $itemData['qty_received'],
                    'unit_id' => $poItem->unit_id,
                    'location_id' => $itemData['location_id'],
                    'batch' => $itemData['batch'] ?? null,
                    'expired_at' => $itemData['expired_at'] ?? null,
                ]);

                // Update PO Item quantity received
                $poItem->increment('qty_received', $itemData['qty_received']);

                // Update Stock
                $stock = Stock::firstOrCreate([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $po->warehouse_id,
                    'location_id' => $itemData['location_id'],
                ], [
                    'qty' => 0,
                    'unit_id' => $poItem->unit_id,
                ]);
                $stock->increment('qty', $itemData['qty_received']);

                // Fetch new total item balance across ALL locations/warehouses
                $totalBalance = Stock::where('item_id', $itemData['item_id'])->sum('qty');

                // Record Stock Movement
                StockMovement::create([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $po->warehouse_id,
                    'type' => 'in',
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $goodsReceipt->id,
                    'qty_in' => $itemData['qty_received'],
                    'qty_out' => 0,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $poItem->unit_id,
                    'harga' => $poItem->harga_beli,
                    'batch' => $itemData['batch'] ?? null,
                    'expired_at' => $itemData['expired_at'] ?? null,
                    'created_by' => auth()->id(),
                ]);
            }

            // Update PO status
            $po->refresh();
            $allDone = true;
            $anyReceived = false;

            foreach ($po->items as $item) {
                if ($item->qty_received < $item->qty_order) {
                    $allDone = false;
                }
                if ($item->qty_received > 0) {
                    $anyReceived = true;
                }
            }

            if ($allDone) {
                $po->update(['status' => 'selesai']);
            } elseif ($anyReceived) {
                $po->update(['status' => 'sebagian_diterima']);
            }

            DB::commit();

            return redirect()->route('transactions.goods-receipts.index')
                ->with('success', 'Penerimaan barang berhasil dikonfirmasi dan stok telah bertambah.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses penerimaan barang: ' . $e->getMessage());
        }
    }

    public function show(GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load([
            'purchaseOrder',
            'warehouse',
            'creator',
            'items.item.unit',
            'items.location',
        ]);

        return Inertia::render('Transaction/GoodsReceipts/Show', [
            'goodsReceipt' => $goodsReceipt,
        ]);
    }
}
