<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Models\StockTake;
use App\Models\StockTakeItem;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StockTakeController extends Controller
{
    public function index(Request $request)
    {
        $stockTakes = StockTake::query()
            ->with(['warehouse', 'creator'])
            ->when($request->search, function ($q, $search) {
                $q->where('no_opname', 'like', "%{$search}%")
                  ->orWhereHas('warehouse', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transaction/StockTakes/Index', [
            'stockTakes' => $stockTakes,
            'filters' => $request->only('search'),
        ]);
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)->get(['id', 'nama', 'kode']);

        return Inertia::render('Transaction/StockTakes/Form', [
            'warehouses' => $warehouses,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'metode' => 'required|in:full,cycle_count',
            'tanggal_mulai' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            // Generate Number: STO-YYYY-MM-NNNNN
            $year = date('Y', strtotime($validated['tanggal_mulai']));
            $month = date('m', strtotime($validated['tanggal_mulai']));
            $prefix = "STO-{$year}-{$month}-";

            $lastSto = StockTake::where('no_opname', 'like', "{$prefix}%")
                ->orderBy('no_opname', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastSto) {
                $lastNumber = intval(substr($lastSto->no_opname, -5));
                $nextNumber = $lastNumber + 1;
            }
            $noOpname = $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            // Create Stock Take Sesi
            $stockTake = StockTake::create([
                'no_opname' => $noOpname,
                'warehouse_id' => $validated['warehouse_id'],
                'metode' => $validated['metode'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            // If method is Full, automatically pull all items that have active stock in this warehouse
            if ($validated['metode'] === 'full') {
                $stocks = Stock::where('warehouse_id', $validated['warehouse_id'])
                    ->where('qty', '>', 0)
                    ->get();

                foreach ($stocks as $stock) {
                    StockTakeItem::create([
                        'stock_take_id' => $stockTake->id,
                        'item_id' => $stock->item_id,
                        'location_id' => $stock->location_id,
                        'qty_sistem' => $stock->qty,
                        'qty_fisik' => 0,
                        'qty_selisih' => -$stock->qty, // default difference is all negative until counted
                        'catatan' => null,
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('transactions.stock-takes.show', $stockTake->id)
                ->with('success', 'Sesi Stok Opname berhasil diinisiasi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menginisiasi Stok Opname: ' . $e->getMessage());
        }
    }

    public function show(StockTake $stockTake)
    {
        $stockTake->load([
            'warehouse',
            'creator',
            'items.item.unit',
            'items.location',
            'adjustments.approver',
        ]);

        // If in draft mode and cycle count, load all available items in warehouse to let user add them manually
        $availableStocks = [];
        if ($stockTake->status === 'draft' && $stockTake->metode === 'cycle_count') {
            $availableStocks = Stock::where('warehouse_id', $stockTake->warehouse_id)
                ->where('qty', '>', 0)
                ->with(['item.unit', 'location'])
                ->get();
        }

        return Inertia::render('Transaction/StockTakes/Show', [
            'stockTake' => $stockTake,
            'availableStocks' => $availableStocks,
        ]);
    }

    public function startCount(Request $request, StockTake $stockTake)
    {
        if ($stockTake->status !== 'draft') {
            return back()->with('error', 'Stok opname sudah dimulai atau dibatalkan.');
        }

        try {
            DB::beginTransaction();

            if ($stockTake->metode === 'cycle_count') {
                $validated = $request->validate([
                    'items' => 'required|array|min:1',
                    'items.*.item_id' => 'required|exists:items,id',
                    'items.*.location_id' => 'required|exists:locations,id',
                ]);

                foreach ($validated['items'] as $itemData) {
                    $stock = Stock::where('item_id', $itemData['item_id'])
                        ->where('warehouse_id', $stockTake->warehouse_id)
                        ->where('location_id', $itemData['location_id'])
                        ->first();

                    StockTakeItem::create([
                        'stock_take_id' => $stockTake->id,
                        'item_id' => $itemData['item_id'],
                        'location_id' => $itemData['location_id'],
                        'qty_sistem' => $stock ? $stock->qty : 0,
                        'qty_fisik' => 0,
                        'qty_selisih' => $stock ? -$stock->qty : 0,
                        'catatan' => null,
                    ]);
                }
            }

            $stockTake->update(['status' => 'berlangsung']);

            DB::commit();

            return back()->with('success', 'Penghitungan fisik stok dimulai. Staff sekarang dapat menginput kuantitas fisik.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memulai Stok Opname: ' . $e->getMessage());
        }
    }

    public function submitCount(Request $request, StockTake $stockTake)
    {
        if ($stockTake->status !== 'berlangsung') {
            return back()->with('error', 'Hanya sesi yang sedang berlangsung yang dapat disimpan.');
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:stock_take_items,id',
            'items.*.qty_fisik' => 'required|integer|min:0',
            'items.*.catatan' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            foreach ($validated['items'] as $itemData) {
                $item = StockTakeItem::findOrFail($itemData['id']);
                $qtySelisih = $itemData['qty_fisik'] - $item->qty_sistem;

                $item->update([
                    'qty_fisik' => $itemData['qty_fisik'],
                    'qty_selisih' => $qtySelisih,
                    'catatan' => $itemData['catatan'] ?? null,
                ]);
            }

            DB::commit();

            return back()->with('success', 'Hasil penghitungan fisik berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan hasil penghitungan: ' . $e->getMessage());
        }
    }

    public function approveAdjustment(StockTake $stockTake)
    {
        if ($stockTake->status !== 'berlangsung') {
            return back()->with('error', 'Hanya sesi yang sedang berlangsung yang dapat disesuaikan.');
        }

        try {
            DB::beginTransaction();

            // Perform stock updates and adjustments
            foreach ($stockTake->items as $item) {
                if ($item->qty_selisih == 0) continue;

                // Update/Create stock record
                $stock = Stock::firstOrCreate([
                    'item_id' => $item->item_id,
                    'warehouse_id' => $stockTake->warehouse_id,
                    'location_id' => $item->location_id,
                ], [
                    'qty' => 0,
                    'unit_id' => $item->item->unit_id,
                ]);

                $stock->update(['qty' => $item->qty_fisik]);

                // Create Stock Adjustment record
                StockAdjustment::create([
                    'stock_take_id' => $stockTake->id,
                    'item_id' => $item->item_id,
                    'warehouse_id' => $stockTake->warehouse_id,
                    'adjustment_qty' => $item->qty_selisih,
                    'reason' => "Stok Opname {$stockTake->no_opname}: Koreksi selisih pencatatan fisik (" . ($item->qty_selisih > 0 ? "+" : "") . "{$item->qty_selisih}).",
                    'approved_by' => auth()->id(),
                ]);

                // Log Stock Movement
                $totalBalance = Stock::where('item_id', $item->item_id)->sum('qty');

                StockMovement::create([
                    'item_id' => $item->item_id,
                    'warehouse_id' => $stockTake->warehouse_id,
                    'type' => $item->qty_selisih > 0 ? 'in' : 'out',
                    'reference_type' => StockTake::class,
                    'reference_id' => $stockTake->id,
                    'qty_in' => $item->qty_selisih > 0 ? $item->qty_selisih : 0,
                    'qty_out' => $item->qty_selisih < 0 ? abs($item->qty_selisih) : 0,
                    'qty_balance' => $totalBalance,
                    'unit_id' => $item->item->unit_id,
                    'harga' => $item->item->harga_beli ?? 0,
                    'created_by' => auth()->id(),
                ]);
            }

            $stockTake->update([
                'status' => 'selesai',
                'tanggal_selesai' => now(),
            ]);

            DB::commit();

            return redirect()->route('transactions.stock-takes.index')
                ->with('success', 'Koreksi Stok Opname berhasil disetujui, stok fisik sistem telah disinkronisasikan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses penyesuaian: ' . $e->getMessage());
        }
    }

    public function destroy(StockTake $stockTake)
    {
        if ($stockTake->status !== 'draft') {
            return back()->with('error', 'Hanya sesi status Draft yang dapat dihapus.');
        }

        $stockTake->delete();

        return redirect()->route('transactions.stock-takes.index')
            ->with('success', 'Sesi Stok Opname berhasil dihapus.');
    }
}
