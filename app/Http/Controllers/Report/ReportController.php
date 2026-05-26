<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomerReturn;
use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockTake;
use App\Models\StockTransfer;
use App\Models\SupplierReturn;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function stock(Request $request)
    {
        $stocks = Stock::query()
            ->select(
                'stocks.item_id',
                'stocks.warehouse_id',
                DB::raw('SUM(stocks.qty) as qty'),
                'items.nama as item_nama',
                'items.kode as item_kode',
                'items.harga_beli',
                'units.nama as unit_nama',
                'categories.nama as category_nama',
                'warehouses.nama as warehouse_nama'
            )
            ->join('items', 'stocks.item_id', '=', 'items.id')
            ->leftJoin('units', 'items.unit_id', '=', 'units.id')
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                $query->where('stocks.warehouse_id', $warehouseId);
            })
            ->when($request->category_id, function ($query, $categoryId) {
                $query->where('items.category_id', $categoryId);
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('items.nama', 'like', "%{$search}%")
                        ->orWhere('items.kode', 'like', "%{$search}%");
                });
            })
            ->groupBy(
                'stocks.item_id',
                'stocks.warehouse_id',
                'items.nama',
                'items.kode',
                'items.harga_beli',
                'units.nama',
                'categories.nama',
                'warehouses.nama'
            )
            ->orderBy('items.nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Reports/Stock', [
            'stocks' => $stocks,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'kode']),
            'categories' => Category::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('search', 'warehouse_id', 'category_id'),
        ]);
    }

    public function stockCard(Request $request)
    {
        $items = Item::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'kode']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'kode']);

        $movements = $this->emptyPaginator();

        if ($request->item_id) {
            $movements = StockMovement::query()
                ->with(['item.unit', 'warehouse', 'creator'])
                ->when($request->item_id, function ($query, $itemId) {
                    $query->where('item_id', $itemId);
                })
                ->when($request->warehouse_id, function ($query, $warehouseId) {
                    $query->where('warehouse_id', $warehouseId);
                })
                ->when($request->start_date, function ($query, $startDate) {
                    $query->whereDate('created_at', '>=', $startDate);
                })
                ->when($request->end_date, function ($query, $endDate) {
                    $query->whereDate('created_at', '<=', $endDate);
                })
                ->latest('created_at')
                ->paginate(20)
                ->withQueryString();
        }

        return Inertia::render('Reports/StockCard', [
            'items' => $items,
            'warehouses' => $warehouses,
            'movements' => $movements,
            'filters' => $request->only('item_id', 'warehouse_id', 'start_date', 'end_date'),
        ]);
    }

    public function transactions(Request $request)
    {
        $applyDateRange = function ($query, $dateField, $warehouseField = null) use ($request) {
            if ($request->start_date) {
                $query->whereDate($dateField, '>=', $request->start_date);
            }
            if ($request->end_date) {
                $query->whereDate($dateField, '<=', $request->end_date);
            }
            if ($warehouseField && $request->warehouse_id) {
                $query->where($warehouseField, $request->warehouse_id);
            }
        };

        $purchaseOrders = PurchaseOrder::query();
        $applyDateRange($purchaseOrders, 'tanggal', 'warehouse_id');

        $goodsReceipts = GoodsReceipt::query();
        $applyDateRange($goodsReceipts, 'tanggal', 'warehouse_id');

        $supplierReturns = SupplierReturn::query();
        $applyDateRange($supplierReturns, 'tanggal');

        $salesOrders = SalesOrder::query();
        $applyDateRange($salesOrders, 'tanggal', 'warehouse_id');

        $deliveryOrders = DeliveryOrder::query();
        $applyDateRange($deliveryOrders, 'tanggal');

        $customerReturns = CustomerReturn::query();
        $applyDateRange($customerReturns, 'tanggal');

        $stockTransfers = StockTransfer::query();
        $applyDateRange($stockTransfers, 'tanggal', 'warehouse_from_id');

        $stockTakes = StockTake::query();
        $applyDateRange($stockTakes, 'tanggal_mulai', 'warehouse_id');

        $summary = [
            [
                'key' => 'purchase_orders',
                'label' => 'Purchase Order',
                'count' => $purchaseOrders->count(),
                'total' => $purchaseOrders->sum('total'),
                'icon' => 'fi-rr-arrow-square-down',
            ],
            [
                'key' => 'goods_receipts',
                'label' => 'Penerimaan Barang',
                'count' => $goodsReceipts->count(),
                'total' => null,
                'icon' => 'fi-rr-clipboard-list',
            ],
            [
                'key' => 'supplier_returns',
                'label' => 'Retur Supplier',
                'count' => $supplierReturns->count(),
                'total' => null,
                'icon' => 'fi-rr-undo',
            ],
            [
                'key' => 'sales_orders',
                'label' => 'Sales Order',
                'count' => $salesOrders->count(),
                'total' => $salesOrders->sum('total'),
                'icon' => 'fi-rr-arrow-square-up',
            ],
            [
                'key' => 'delivery_orders',
                'label' => 'Delivery Order',
                'count' => $deliveryOrders->count(),
                'total' => null,
                'icon' => 'fi-rr-box-open',
            ],
            [
                'key' => 'customer_returns',
                'label' => 'Retur Pelanggan',
                'count' => $customerReturns->count(),
                'total' => null,
                'icon' => 'fi-rr-redo',
            ],
            [
                'key' => 'stock_transfers',
                'label' => 'Transfer Stok',
                'count' => $stockTransfers->count(),
                'total' => null,
                'icon' => 'fi-rr-arrows-repeat',
            ],
            [
                'key' => 'stock_takes',
                'label' => 'Stok Opname',
                'count' => $stockTakes->count(),
                'total' => null,
                'icon' => 'fi-rr-list-check',
            ],
        ];

        return Inertia::render('Reports/Transactions', [
            'summary' => $summary,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'kode']),
            'filters' => $request->only('start_date', 'end_date', 'warehouse_id'),
        ]);
    }

    private function emptyPaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 20, 1, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }
}
