<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Models\DeliveryOrder;
use App\Models\Customer;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CustomerReturnController extends Controller
{
    public function index(Request $request)
    {
        $customerReturns = CustomerReturn::query()
            ->with(['deliveryOrder', 'customer', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_retur', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/CustomerReturns/Index', [
            'customerReturns' => $customerReturns,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $activeDos = DeliveryOrder::whereIn('status', ['dikirim', 'diterima', 'selesai'])
            ->with('customer')
            ->get(['id', 'no_do', 'customer_id']);

        $selectedDo = null;
        $locations = [];

        if ($request->delivery_order_id) {
            $selectedDo = DeliveryOrder::with([
                'pickingList.items.item.unit',
                'pickingList.items.unit',
                'pickingList.salesOrder.warehouse',
                'customer',
            ])->findOrFail($request->delivery_order_id);

            // Load active locations of the receiving warehouse to put back returned stock
            $locations = Location::where('warehouse_id', $selectedDo->pickingList->salesOrder->warehouse_id)
                ->where('is_active', true)
                ->get(['id', 'zona', 'rak', 'kolom', 'baris']);
        }

        $customers = Customer::where('status', 'aktif')->get(['id', 'nama', 'kode']);

        return Inertia::render('Transaction/CustomerReturns/Form', [
            'activeDos' => $activeDos,
            'selectedDo' => $selectedDo,
            'locations' => $locations,
            'customers' => $customers,
            'doId' => $request->delivery_order_id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'delivery_order_id' => 'nullable|exists:delivery_orders,id',
            'tanggal' => 'required|date',
            'alasan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.location_id' => 'required|exists:locations,id',
            'items.*.kondisi' => 'required|in:baik,rusak',
            'items.*.catatan' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $do = null;
            $warehouseId = null;

            if ($validated['delivery_order_id']) {
                $do = DeliveryOrder::findOrFail($validated['delivery_order_id']);
                $warehouseId = $do->pickingList->salesOrder->warehouse_id;
            } else {
                $firstWarehouse = Warehouse::where('is_active', true)->first();
                if (!$firstWarehouse) {
                    throw new \Exception('Tidak ada gudang aktif untuk memproses pengembalian barang.');
                }
                $warehouseId = $firstWarehouse->id;
            }

            // Generate Return Number: RC-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "RC-{$year}-{$month}-";

            $lastRc = CustomerReturn::where('no_retur', 'like', "{$prefix}%")
                ->orderBy('no_retur', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastRc) {
                $lastNumber = intval(substr($lastRc->no_retur, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noRetur = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Return Record
            $customerReturn = CustomerReturn::create([
                'no_retur' => $noRetur,
                'delivery_order_id' => $validated['delivery_order_id'],
                'customer_id' => $validated['customer_id'],
                'tanggal' => $validated['tanggal'],
                'alasan' => $validated['alasan'],
                'status' => 'selesai',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                // Save Item Return
                CustomerReturnItem::create([
                    'customer_return_id' => $customerReturn->id,
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'unit_id' => $itemData['unit_id'],
                    'kondisi' => $itemData['kondisi'],
                    'catatan' => $itemData['catatan'] ?? null,
                ]);

                // Increment Stock only if condition is 'baik' (Good)
                if ($itemData['kondisi'] === 'baik') {
                    $stock = Stock::firstOrCreate([
                        'item_id' => $itemData['item_id'],
                        'warehouse_id' => $warehouseId,
                        'location_id' => $itemData['location_id'],
                    ], [
                        'qty' => 0,
                        'unit_id' => $itemData['unit_id'],
                    ]);

                    $stock->increment('qty', $itemData['qty']);

                    // Fetch new balance
                    $totalBalance = Stock::where('item_id', $itemData['item_id'])->sum('qty');

                    // Record Stock Movement
                    StockMovement::create([
                        'item_id' => $itemData['item_id'],
                        'warehouse_id' => $warehouseId,
                        'type' => 'in',
                        'reference_type' => CustomerReturn::class,
                        'reference_id' => $customerReturn->id,
                        'qty_in' => $itemData['qty'],
                        'qty_out' => 0,
                        'qty_balance' => $totalBalance,
                        'unit_id' => $itemData['unit_id'],
                        'harga' => 0,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('transactions.customer-returns.index')
                ->with('success', 'Retur pelanggan berhasil diproses.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses retur pelanggan: ' . $e->getMessage());
        }
    }

    public function show(CustomerReturn $customerReturn)
    {
        $customerReturn->load([
            'deliveryOrder',
            'customer',
            'creator',
            'items.item.unit',
            'items.unit',
        ]);

        return Inertia::render('Transaction/CustomerReturns/Show', [
            'customerReturn' => $customerReturn,
        ]);
    }
}
