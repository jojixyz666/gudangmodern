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

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $transfers = StockTransfer::query()
            ->with(['warehouseFrom', 'warehouseTo', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_transfer', 'like', "%{$search}%")
                  ->orWhereHas('warehouseFrom', fn ($query) => $query->where('nama', 'like', "%{$search}%"))
                  ->orWhereHas('warehouseTo', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/StockTransfers/Index', [
            'transfers' => $transfers,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);
        
        $selectedFromWarehouseId = $request->warehouse_from_id;
        $selectedToWarehouseId = $request->warehouse_to_id;

        $availableStocks = [];
        $destinationLocations = [];

        if ($selectedFromWarehouseId) {
            // Load items that have active stock in this warehouse
            $availableStocks = Stock::where('warehouse_id', $selectedFromWarehouseId)
                ->where('qty', '>', 0)
                ->with(['item.unit', 'location'])
                ->get();
        }

        if ($selectedToWarehouseId) {
            // Load rack locations for destination warehouse
            $destinationLocations = Location::where('warehouse_id', $selectedToWarehouseId)
                ->where('is_active', true)
                ->get(['id', 'zona', 'rak', 'kolom', 'baris']);
        }

        return Inertia::render('Transaction/StockTransfers/Form', [
            'warehouses' => $warehouses,
            'warehouseFromId' => $selectedFromWarehouseId,
            'warehouseToId' => $selectedToWarehouseId,
            'availableStocks' => $availableStocks,
            'destinationLocations' => $destinationLocations,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_from_id' => 'required|exists:warehouses,id|different:warehouse_to_id',
            'warehouse_to_id' => 'required|exists:warehouses,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.location_from_id' => 'required|exists:locations,id',
            'items.*.location_to_id' => 'required|exists:locations,id',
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

            // Create Stock Transfer
            $transfer = StockTransfer::create([
                'no_transfer' => $noTransfer,
                'warehouse_from_id' => $validated['warehouse_from_id'],
                'warehouse_to_id' => $validated['warehouse_to_id'],
                'tanggal' => $validated['tanggal'],
                'status' => 'draft',
                'catatan' => $validated['catatan'],
                'created_by' => auth()->id(),
            ]);

            // Save Items
            foreach ($validated['items'] as $itemData) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'unit_id' => $itemData['unit_id'],
                    'location_from_id' => $itemData['location_from_id'],
                    'location_to_id' => $itemData['location_to_id'],
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.transfers.index')
                ->with('success', 'Transfer stok berhasil dibuat dengan status Draft.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat transfer stok: ' . $e->getMessage());
        }
    }

    public function show(StockTransfer $transfer)
    {
        $transfer->load([
            'warehouseFrom',
            'warehouseTo',
            'creator',
            'approver',
            'items.item.unit',
            'items.locationFrom',
            'items.locationTo',
        ]);

        return Inertia::render('Transaction/StockTransfers/Show', [
            'transfer' => $transfer,
        ]);
    }

    public function approve(StockTransfer $transfer)
    {
        if ($transfer->status !== 'draft') {
            return back()->with('error', 'Hanya transfer status Draft yang dapat disetujui.');
        }

        $transfer->update([
            'status' => 'disetujui',
            'approved_by' => auth()->id(),
        ]);

        return back()->with('success', 'Transfer stok telah disetujui oleh manajer.');
    }

    public function ship(StockTransfer $transfer)
    {
        if ($transfer->status !== 'disetujui') {
            return back()->with('error', 'Hanya transfer status Disetujui yang dapat dikirim.');
        }

        try {
            DB::beginTransaction();

            $transfer->update(['status' => 'dalam_perjalanan']);

            // Decrement stock from origin
            foreach ($transfer->items as $item) {
                $stock = Stock::where('item_id', $item->item_id)
                    ->where('warehouse_id', $transfer->warehouse_from_id)
                    ->where('location_id', $item->location_from_id)
                    ->first();

                if (!$stock || $stock->qty < $item->qty) {
                    throw new \Exception("Stok barang di lokasi asal tidak mencukupi untuk item_id: {$item->item_id}.");
                }

                $stock->decrement('qty', $item->qty);

                // Log Stock Movement Out
                $totalBalance = Stock::where('item_id', $item->item_id)->sum('qty');

                StockMovement::create([
                    'item_id' => $item->item_id,
                    'warehouse_id' => $transfer->warehouse_from_id,
                    'type' => 'out',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'qty_in' => 0,
                    'qty_out' => $item->qty,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $item->unit_id,
                    'harga' => $item->item?->harga_beli ?? 0,
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return back()->with('success', 'Barang telah dikirim dan stok gudang asal telah dikurangi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pengiriman: ' . $e->getMessage());
        }
    }

    public function receive(StockTransfer $transfer)
    {
        if ($transfer->status !== 'dalam_perjalanan') {
            return back()->with('error', 'Hanya transfer status Dalam Perjalanan yang dapat diterima.');
        }

        try {
            DB::beginTransaction();

            $transfer->update(['status' => 'diterima']);

            // Increment stock at destination
            foreach ($transfer->items as $item) {
                $stock = Stock::firstOrCreate([
                    'item_id' => $item->item_id,
                    'warehouse_id' => $transfer->warehouse_to_id,
                    'location_id' => $item->location_to_id,
                ], [
                    'qty' => 0,
                    'unit_id' => $item->unit_id,
                ]);

                $stock->increment('qty', $item->qty);

                // Log Stock Movement In
                $totalBalance = Stock::where('item_id', $item->item_id)->sum('qty');

                StockMovement::create([
                    'item_id' => $item->item_id,
                    'warehouse_id' => $transfer->warehouse_to_id,
                    'type' => 'in',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'qty_in' => $item->qty,
                    'qty_out' => 0,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $item->unit_id,
                    'harga' => $item->item?->harga_beli ?? 0,
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return back()->with('success', 'Barang telah diterima di gudang tujuan dan stok telah bertambah.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menerima transfer stok: ' . $e->getMessage());
        }
    }

    public function destroy(StockTransfer $transfer)
    {
        if ($transfer->status !== 'draft') {
            return back()->with('error', 'Hanya transfer status Draft yang dapat dihapus.');
        }

        $transfer->delete();

        return redirect()->route('transactions.transfers.index')
            ->with('success', 'Transfer stok berhasil dihapus.');
    }
}
