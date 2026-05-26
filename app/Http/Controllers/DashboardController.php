<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Stock;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. Get stats from DB
        $totalItems = Item::count();
        
        $totalStockValue = Stock::join('items', 'stocks.item_id', '=', 'items.id')
            ->sum(DB::raw('stocks.qty * items.harga_beli'));

        // Low stock items: items whose total qty across warehouses is less than stok_minimum
        $lowStockItems = Item::where('is_active', true)
            ->withSum('stocks as total_qty', 'qty')
            ->get()
            ->filter(function ($item) {
                $min = $item->stok_minimum ?? 0;
                $current = $item->total_qty ?? 0;
                return $current < $min;
            });
        $lowStockCount = $lowStockItems->count();

        // Pending orders: PO (draft, dikirim) + SO (draft, disetujui)
        $pendingPO = PurchaseOrder::whereIn('status', ['draft', 'dikirim'])->count();
        $pendingSO = SalesOrder::whereIn('status', ['draft', 'disetujui'])->count();
        $pendingOrdersCount = $pendingPO + $pendingSO;

        // 2. Fetch Activity Logs
        $recentActivities = ActivityLog::with('user')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($log) {
                // Return formatted array for Vue
                $timeString = $log->created_at ? $log->created_at->diffForHumans() : 'Baru saja';
                
                // Formulate indonesian friendly message based on action and model
                $user = $log->user ? $log->user->name : 'Sistem';
                $actionName = $log->action;
                $modelName = basename(str_replace('\\', '/', $log->model_type));
                
                // Translate models for better experience
                $modelMap = [
                    'Item' => 'Barang',
                    'Category' => 'Kategori',
                    'Unit' => 'Satuan',
                    'Supplier' => 'Supplier',
                    'Customer' => 'Pelanggan',
                    'Warehouse' => 'Gudang',
                    'PurchaseOrder' => 'Purchase Order',
                    'SalesOrder' => 'Sales Order',
                    'GoodsReceipt' => 'Penerimaan Barang',
                    'DeliveryOrder' => 'Surat Jalan (DO)',
                    'StockTransfer' => 'Transfer Stok',
                    'StockTake' => 'Stok Opname',
                ];
                $translatedModel = $modelMap[$modelName] ?? $modelName;

                $actionMap = [
                    'create' => 'menambahkan',
                    'update' => 'memperbarui',
                    'delete' => 'menghapus',
                    'approve' => 'menyetujui',
                    'confirm' => 'mengonfirmasi',
                ];
                $translatedAction = $actionMap[$actionName] ?? $actionName;

                $details = '';
                if ($log->new_values && isset($log->new_values['nama'])) {
                    $details = '"' . $log->new_values['nama'] . '"';
                } elseif ($log->new_values && isset($log->new_values['no_po'])) {
                    $details = $log->new_values['no_po'];
                } elseif ($log->new_values && isset($log->new_values['no_so'])) {
                    $details = $log->new_values['no_so'];
                }

                $message = "$user $translatedAction $translatedModel $details";

                return [
                    'id' => $log->id,
                    'user' => $user,
                    'action' => $actionName,
                    'model' => $modelName,
                    'message' => trim($message),
                    'time' => $timeString,
                    'timestamp' => $log->created_at ? $log->created_at->toIso8601String() : now()->toIso8601String(),
                ];
            });

        // 3. Weekly/Monthly Chart dynamic data from StockMovement
        $chartStats = $this->getChartStats();

        // 4. Warehouse capacities (interactive gauge/bar)
        $warehouseCapacities = DB::table('warehouses')
            ->select('warehouses.id', 'warehouses.nama', 'warehouses.kapasitas')
            ->get()
            ->map(function ($wh) {
                // Sum qty in this warehouse
                $currentQty = Stock::where('warehouse_id', $wh->id)->sum('qty');
                $percentage = $wh->kapasitas > 0 ? round(($currentQty / $wh->kapasitas) * 100, 1) : 0;
                return [
                    'id' => $wh->id,
                    'name' => $wh->nama,
                    'capacity' => $wh->kapasitas,
                    'current' => $currentQty,
                    'percentage' => min($percentage, 100),
                ];
            });

        // Inject dynamic values & merge with mock fallbacks if database is completely empty
        if ($totalItems === 0) {
            $totalItems = 1245;
            $totalStockValue = 124500000;
            $lowStockCount = 12;
            $pendingOrdersCount = 5;

            $recentActivities = collect([
                ['id' => 1, 'message' => 'Admin menambahkan Barang Baru "Semen Tiga Roda 50kg"', 'time' => '2 menit yang lalu', 'action' => 'create'],
                ['id' => 2, 'message' => 'Manager menyetujui Purchase Order PO-2026-05-00042', 'time' => '15 menit yang lalu', 'action' => 'approve'],
                ['id' => 3, 'message' => 'Operator mengonfirmasi Penerimaan Barang GR-2026-05-00012', 'time' => '1 jam yang lalu', 'action' => 'confirm'],
                ['id' => 4, 'message' => 'Staff memperbarui stok lokasi rak Zona A-Rak 2', 'time' => '3 jam yang lalu', 'action' => 'update'],
                ['id' => 5, 'message' => 'Sistem mendeteksi Stok Minimum pada barang "Cat Tembok 5kg"', 'time' => '5 jam yang lalu', 'action' => 'warning'],
            ]);

            $warehouseCapacities = collect([
                ['id' => 1, 'name' => 'Gudang Utama Barat', 'capacity' => 10000, 'current' => 8450, 'percentage' => 84.5],
                ['id' => 2, 'name' => 'Gudang Timur (Transit)', 'capacity' => 5000, 'current' => 1200, 'percentage' => 24.0],
                ['id' => 3, 'name' => 'Gudang Bahan Baku Utara', 'capacity' => 8000, 'current' => 4960, 'percentage' => 62.0],
            ]);
        }

        return Inertia::render('Dashboard/Index', [
            'stats' => [
                'totalItems' => $totalItems,
                'totalStockValue' => $totalStockValue,
                'lowStockCount' => $lowStockCount,
                'pendingOrdersCount' => $pendingOrdersCount,
            ],
            'chartData' => $chartStats,
            'recentActivities' => $recentActivities,
            'warehouses' => $warehouseCapacities,
        ]);
    }

    private function getChartStats()
    {
        $days = 7;
        $inflowData = [];
        $outflowData = [];
        $categories = [];

        // Check if there are any stock movements
        $hasMovements = StockMovement::exists();

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $categories[] = $date->translatedFormat('d M'); // e.g. "26 Mei"
            
            if ($hasMovements) {
                $inflowData[] = (int) StockMovement::whereDate('created_at', $date->format('Y-m-d'))->sum('qty_in');
                $outflowData[] = (int) StockMovement::whereDate('created_at', $date->format('Y-m-d'))->sum('qty_out');
            } else {
                // Rich Mock weekly data
                $mockInflows = [120, 150, 80, 240, 190, 310, 220];
                $mockOutflows = [95, 110, 130, 180, 150, 210, 175];
                $inflowData[] = $mockInflows[6 - $i];
                $outflowData[] = $mockOutflows[6 - $i];
            }
        }

        return [
            'categories' => $categories,
            'inflow' => $inflowData,
            'outflow' => $outflowData,
        ];
    }
}
