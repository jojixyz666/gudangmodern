<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Models\Location;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BinTransferController extends Controller
{
    public function index(Request $request)
    {
        // Only show transfers where warehouse_from_id matches warehouse_to_id
        $transfers = StockTransfer::query()
            ->whereColumn('warehouse_from_id', 'warehouse_to_id')
            ->with(['warehouseFrom', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_transfer', 'like', "%{$search}%")
                  ->orWhereHas('warehouseFrom', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/BinTransfers/Index', [
            'transfers' => $transfers,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);
        
        $selectedWarehouseId = $request->warehouse_id;
        $availableStocks = [];
        $locations = [];

        if ($selectedWarehouseId) {
            // Load items that have active stock in this warehouse
            $availableStocks = Stock::where('warehouse_id', $selectedWarehouseId)
                ->where('qty', '>', 0)
                ->with(['item.unit', 'location'])
                ->get();

            // Load all rack locations in this warehouse
            $locations = Location::where('warehouse_id', $selectedWarehouseId)
                ->where('is_active', true)
                ->get(['id', 'zona', 'rak', 'kolom', 'baris']);
        }

        return Inertia::render('Transaction/BinTransfers/Form', [
            'warehouses' => $warehouses,
            'warehouseId' => $selectedWarehouseId,
            'availableStocks' => $availableStocks,
            'locations' => $locations,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.location_from_id' => 'required|exists:locations,id',
            'items.*.location_to_id' => 'required|exists:locations,id|different:items.*.location_from_id',
        ]);

        try {
            DB::beginTransaction();

            // Generate Number
            // Prefix: TR-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal']));
            $month = date('m', strtotime($validated['tanggal']));
            $prefix = "TR-{$year}-{$month}-";

            $lastTr = StockTransfer::where('no_transfer', 'like', "{$prefix}%")
                ->orderBy('no_transfer', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastTr) {
                $lastNumber = intval(substr($lastTr->no_transfer, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noTransfer = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Stock Transfer (status direct to 'diterima' since it is intra-warehouse)
            $transfer = StockTransfer::create([
                'no_transfer' => $noTransfer,
                'warehouse_from_id' => $validated['warehouse_id'],
                'warehouse_to_id' => $validated['warehouse_id'],
                'tanggal' => $validated['tanggal'],
                'status' => 'diterima', // instantly complete
                'catatan' => $validated['catatan'],
                'created_by' => auth()->id(),
                'approved_by' => auth()->id(), // auto approved
            ]);

            // Save Items & Execute stock movements instantly
            foreach ($validated['items'] as $itemData) {
                // 1. Decrement stock from origin location
                $stockFrom = Stock::where('item_id', $itemData['item_id'])
                    ->where('warehouse_id', $validated['warehouse_id'])
                    ->where('location_id', $itemData['location_from_id'])
                    ->first();

                if (!$stockFrom || $stockFrom->qty < $itemData['qty']) {
                    throw new \Exception("Stok barang di rak asal tidak mencukupi.");
                }

                $stockFrom->decrement('qty', $itemData['qty']);

                // 2. Increment stock in destination location
                $stockTo = Stock::firstOrCreate([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'location_id' => $itemData['location_to_id'],
                ], [
                    'qty' => 0,
                    'unit_id' => $itemData['unit_id'],
                ]);

                $stockTo->increment('qty', $itemData['qty']);

                // Save Item
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'unit_id' => $itemData['unit_id'],
                    'location_from_id' => $itemData['location_from_id'],
                    'location_to_id' => $itemData['location_to_id'],
                ]);

                // 3. Log Stock Movement Out (Source location)
                $totalBalance = Stock::where('item_id', $itemData['item_id'])->sum('qty');

                StockMovement::create([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'type' => 'out',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'qty_in' => 0,
                    'qty_out' => $itemData['qty'],
                    'qty_balance' => $totalBalance,
                    'unit_id' => $itemData['unit_id'],
                    'harga' => $stockFrom->item?->harga_beli ?? 0,
                    'created_by' => auth()->id(),
                ]);

                // 4. Log Stock Movement In (Destination location)
                StockMovement::create([
                    'item_id' => $itemData['item_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'type' => 'in',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'qty_in' => $itemData['qty'],
                    'qty_out' => 0,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $itemData['unit_id'],
                    'harga' => $stockFrom->item?->harga_beli ?? 0,
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.bin-transfers.index')
                ->with('success', 'Pemindahan antar rak (Bin Transfer) berhasil disimpan dan stok ter-update secara instan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pemindahan rak: ' . $e->getMessage());
        }
    }

    public function show(StockTransfer $transfer)
    {
        // Enforce that it's a bin transfer
        if ($transfer->warehouse_from_id !== $transfer->warehouse_to_id) {
            abort(404);
        }

        $transfer->load([
            'warehouseFrom',
            'creator',
            'items.item.unit',
            'items.locationFrom',
            'items.locationTo',
        ]);

        return Inertia::render('Transaction/BinTransfers/Show', [
            'transfer' => $transfer,
        ]);
    }
}
