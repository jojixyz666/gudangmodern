<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\PickingList;
use App\Models\PickingListItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DeliveryOrderController extends Controller
{
    public function index(Request $request)
    {
        $deliveryOrders = DeliveryOrder::query()
            ->with(['pickingList', 'customer', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_do', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/DeliveryOrders/Index', [
            'deliveryOrders' => $deliveryOrders,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        // Fetch picking lists that are selesai and do not have a DO yet
        $pickingLists = PickingList::where('status', 'selesai')
            ->whereDoesntHave('deliveryOrder')
            ->with('salesOrder.customer')
            ->get(['id', 'no_pl', 'sales_order_id']);

        $selectedPl = null;

        if ($request->picking_list_id) {
            $selectedPl = PickingList::with([
                'salesOrder.customer',
                'salesOrder.warehouse',
                'items.item.unit',
                'items.unit',
                'items.location',
            ])->findOrFail($request->picking_list_id);
        }

        return Inertia::render('Transaction/DeliveryOrders/Form', [
            'pickingLists' => $pickingLists,
            'selectedPl' => $selectedPl,
            'plId' => $request->picking_list_id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'picking_list_id' => 'required|exists:picking_lists,id',
            'tanggal' => 'required|date',
            'no_resi' => 'nullable|string|max:100',
            'kurir' => 'nullable|string|max:100',
            'nama_kendaraan' => 'nullable|string|max:100',
            'catatan' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $pl = PickingList::findOrFail($validated['picking_list_id']);
            $so = $pl->salesOrder;

            // Generate DO Number: DO-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "DO-{$year}-{$month}-";

            $lastDo = DeliveryOrder::where('no_do', 'like', "{$prefix}%")
                ->orderBy('no_do', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastDo) {
                $lastNumber = intval(substr($lastDo->no_do, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noDo = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Delivery Order
            $deliveryOrder = DeliveryOrder::create([
                'no_do' => $noDo,
                'picking_list_id' => $pl->id,
                'customer_id' => $so->customer_id,
                'tanggal' => $validated['tanggal'],
                'no_resi' => $validated['no_resi'],
                'kurir' => $validated['kurir'],
                'nama_kendaraan' => $validated['nama_kendaraan'],
                'status' => 'dikirim', // Automatically set as sent to perform stock updates
                'created_by' => auth()->id(),
            ]);

            foreach ($pl->items as $plItem) {
                if ($plItem->qty_actual <= 0) continue;

                $soItem = SalesOrderItem::findOrFail($plItem->sales_order_item_id);

                // Check stock availability
                $stock = Stock::where('item_id', $plItem->item_id)
                    ->where('warehouse_id', $so->warehouse_id)
                    ->where('location_id', $plItem->location_id)
                    ->first();

                if (!$stock || $stock->qty < $plItem->qty_actual) {
                    $itemName = $plItem->item->nama;
                    throw new \Exception("Stok tidak mencukupi untuk pengiriman '{$itemName}' di lokasi terpilih.");
                }

                // Decrement Stock
                $stock->decrement('qty', $plItem->qty_actual);

                // Fetch new total item balance across ALL locations/warehouses
                $totalBalance = Stock::where('item_id', $plItem->item_id)->sum('qty');

                // Record Stock Movement
                StockMovement::create([
                    'item_id' => $plItem->item_id,
                    'warehouse_id' => $so->warehouse_id,
                    'type' => 'out',
                    'reference_type' => DeliveryOrder::class,
                    'reference_id' => $deliveryOrder->id,
                    'qty_in' => 0,
                    'qty_out' => $plItem->qty_actual,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $plItem->unit_id,
                    'harga' => $soItem->harga_jual,
                    'batch' => null,
                    'expired_at' => null,
                    'created_by' => auth()->id(),
                ]);

                // Increment SO Item sent quantity
                $soItem->increment('qty_sent', $plItem->qty_actual);
            }

            // Update SO Status
            $so->refresh();
            $allSent = true;
            foreach ($so->items as $item) {
                if ($item->qty_sent < $item->qty_order) {
                    $allSent = false;
                }
            }

            if ($allSent) {
                $so->update(['status' => 'selesai']);
            } else {
                $so->update(['status' => 'dikirim']);
            }

            DB::commit();

            return redirect()->route('transactions.delivery-orders.index')
                ->with('success', 'Surat Jalan (Delivery Order) berhasil diterbitkan dan stok telah dikurangi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses Delivery Order: ' . $e->getMessage());
        }
    }

    public function show(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load([
            'pickingList.items.item.unit',
            'pickingList.items.unit',
            'pickingList.items.location',
            'pickingList.salesOrder.warehouse',
            'customer',
            'creator',
        ]);

        return Inertia::render('Transaction/DeliveryOrders/Show', [
            'deliveryOrder' => $deliveryOrder,
        ]);
    }
}
