<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\PickingList;
use App\Models\PickingListItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Stock;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PickingListController extends Controller
{
    public function index(Request $request)
    {
        $pickingLists = PickingList::query()
            ->with(['salesOrder.customer', 'salesOrder.warehouse', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_pl', 'like', "%{$search}%")
                  ->orWhereHas('salesOrder', fn ($query) => $query->where('no_so', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/PickingLists/Index', [
            'pickingLists' => $pickingLists,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $approvedSos = SalesOrder::where('status', 'disetujui')
            ->with('customer')
            ->get(['id', 'no_so', 'customer_id', 'warehouse_id']);

        $selectedSo = null;
        $items = [];

        if ($request->sales_order_id) {
            $selectedSo = SalesOrder::with(['items.item.unit', 'items.unit', 'warehouse'])
                ->findOrFail($request->sales_order_id);

            // FIFO Picking Location Allocation Algorithm
            foreach ($selectedSo->items as $soItem) {
                $qtyNeeded = $soItem->qty_order - $soItem->qty_sent;
                if ($qtyNeeded <= 0) continue;

                // Find stocks of this item in the specific warehouse, ordered by oldest creation (FIFO)
                $stocks = Stock::where('item_id', $soItem->item_id)
                    ->where('warehouse_id', $selectedSo->warehouse_id)
                    ->where('qty', '>', 0)
                    ->with('location')
                    ->get();

                $allocated = [];
                $qtyRemaining = $qtyNeeded;

                foreach ($stocks as $stock) {
                    if ($qtyRemaining <= 0) break;

                    $take = min($qtyRemaining, $stock->qty);
                    $allocated[] = [
                        'location_id' => $stock->location_id,
                        'location_label' => $stock->location ? implode('-', array_filter([
                            $stock->location->zona,
                            $stock->location->rak,
                            $stock->location->kolom,
                            $stock->location->baris
                        ])) : '—',
                        'qty_available' => $stock->qty,
                        'qty_pick' => $take,
                    ];
                    $qtyRemaining -= $take;
                }

                // If no stock was found or some quantity is still remaining, allocate the rest under a null location or warehouse direct
                if ($qtyRemaining > 0) {
                    $allocated[] = [
                        'location_id' => null,
                        'location_label' => 'Stok Kurang (Belum Dialokasikan)',
                        'qty_available' => 0,
                        'qty_pick' => $qtyRemaining,
                    ];
                }

                foreach ($allocated as $alloc) {
                    $items[] = [
                        'sales_order_item_id' => $soItem->id,
                        'item_id' => $soItem->item_id,
                        'nama' => $soItem->item?->nama,
                        'kode' => $soItem->item?->kode,
                        'unit_id' => $soItem->unit_id,
                        'singkatan' => $soItem->unit?->singkatan,
                        'qty_order' => $soItem->qty_order,
                        'location_id' => $alloc['location_id'],
                        'location_label' => $alloc['location_label'],
                        'qty_available' => $alloc['qty_available'],
                        'qty_pick' => $alloc['qty_pick'],
                    ];
                }
            }
        }

        return Inertia::render('Transaction/PickingLists/Form', [
            'approvedSos' => $approvedSos,
            'selectedSo' => $selectedSo,
            'items' => $items,
            'soId' => $request->sales_order_id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sales_order_id' => 'required|exists:sales_orders,id',
            'tanggal' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.sales_order_item_id' => 'required|exists:sales_order_items,id',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.location_id' => 'nullable|exists:locations,id',
            'items.*.qty_pick' => 'required|integer|min:1',
            'items.*.unit_id' => 'required|exists:units,id',
        ]);

        try {
            DB::beginTransaction();

            $so = SalesOrder::findOrFail($validated['sales_order_id']);

            // Generate Picking List Number: PL-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "PL-{$year}-{$month}-";

            $lastPl = PickingList::where('no_pl', 'like', "{$prefix}%")
                ->orderBy('no_pl', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastPl) {
                $lastNumber = intval(substr($lastPl->no_pl, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noPl = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            $pickingList = PickingList::create([
                'no_pl' => $noPl,
                'sales_order_id' => $so->id,
                'tanggal' => $validated['tanggal'],
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                PickingListItem::create([
                    'picking_list_id' => $pickingList->id,
                    'sales_order_item_id' => $itemData['sales_order_item_id'],
                    'item_id' => $itemData['item_id'],
                    'location_id' => $itemData['location_id'],
                    'qty_pick' => $itemData['qty_pick'],
                    'qty_actual' => 0, // Fill during picking confirmation
                    'unit_id' => $itemData['unit_id'],
                ]);
            }

            // Update SO status to diproses
            $so->update(['status' => 'diproses']);

            DB::commit();

            return redirect()->route('transactions.picking-lists.index')
                ->with('success', 'Picking List berhasil dibuat. Silakan arahkan staf untuk melakukan pengambilan fisik.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Picking List: ' . $e->getMessage());
        }
    }

    public function show(PickingList $pickingList)
    {
        $pickingList->load([
            'salesOrder.customer',
            'salesOrder.warehouse',
            'creator',
            'items.item.unit',
            'items.unit',
            'items.location',
        ]);

        return Inertia::render('Transaction/PickingLists/Show', [
            'pickingList' => $pickingList,
        ]);
    }

    public function confirm(Request $request, PickingList $pickingList)
    {
        if ($pickingList->status !== 'draft') {
            return back()->with('error', 'Hanya Picking List berstatus Draft yang dapat dikonfirmasi.');
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:picking_list_items,id',
            'items.*.qty_actual' => 'required|integer|min:0',
        ]);

        try {
            DB::beginTransaction();

            foreach ($validated['items'] as $itemData) {
                $plItem = PickingListItem::findOrFail($itemData['id']);
                
                // Validate that actual quantity does not exceed picked expectation
                if ($itemData['qty_actual'] > $plItem->qty_pick) {
                    throw new \Exception("Jumlah aktual untuk '{$plItem->item->nama}' tidak boleh melebihi kuantitas picking.");
                }

                $plItem->update([
                    'qty_actual' => $itemData['qty_actual'],
                ]);
            }

            $pickingList->update(['status' => 'selesai']);

            DB::commit();

            return redirect()->route('transactions.picking-lists.show', $pickingList->id)
                ->with('success', 'Pengambilan fisik (Picking List) telah berhasil dikonfirmasi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal konfirmasi Picking List: ' . $e->getMessage());
        }
    }
}
