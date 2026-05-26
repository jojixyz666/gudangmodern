<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Master\ItemController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\WarehouseController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Transaction\PurchaseOrderController;
use App\Http\Controllers\Transaction\GoodsReceiptController;
use App\Http\Controllers\Transaction\SupplierReturnController;
use App\Http\Controllers\Transaction\SalesOrderController;
use App\Http\Controllers\Transaction\PickingListController;
use App\Http\Controllers\Transaction\DeliveryOrderController;
use App\Http\Controllers\Transaction\CustomerReturnController;
use App\Http\Controllers\Transaction\StockTransferController;
use App\Http\Controllers\Transaction\BinTransferController;
use App\Http\Controllers\Transaction\StockTakeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Report\ReportController;
use App\Http\Controllers\Settings\SettingsController;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Master Data Routes
    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('categories', CategoryController::class);
        Route::resource('units', UnitController::class);
        Route::resource('items', ItemController::class);
        Route::resource('suppliers', SupplierController::class);
        Route::resource('customers', CustomerController::class);
        Route::resource('warehouses', WarehouseController::class);
        Route::resource('users', UserController::class);
        
        // Locations within Warehouse
        Route::post('warehouses/{warehouse}/locations', [WarehouseController::class, 'storeLocation'])->name('warehouses.locations.store');
        Route::put('locations/{location}', [WarehouseController::class, 'updateLocation'])->name('locations.update');
        Route::delete('locations/{location}', [WarehouseController::class, 'destroyLocation'])->name('locations.destroy');
    });

    // Transaction Routes
    Route::prefix('transactions')->name('transactions.')->group(function () {
        // Purchase Orders
        Route::resource('purchase-orders', PurchaseOrderController::class);
        Route::post('purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');

        // Goods Receipts
        Route::resource('goods-receipts', GoodsReceiptController::class)->only(['index', 'create', 'store', 'show']);

        // Supplier Returns
        Route::resource('supplier-returns', SupplierReturnController::class)->only(['index', 'create', 'store', 'show']);

        // Sales Orders
        Route::resource('sales-orders', SalesOrderController::class);
        Route::post('sales-orders/{sales_order}/approve', [SalesOrderController::class, 'approve'])->name('sales-orders.approve');

        // Picking Lists
        Route::resource('picking-lists', PickingListController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('picking-lists/{picking_list}/confirm', [PickingListController::class, 'confirm'])->name('picking-lists.confirm');

        // Delivery Orders
        Route::resource('delivery-orders', DeliveryOrderController::class)->only(['index', 'create', 'store', 'show']);

        // Customer Returns
        Route::resource('customer-returns', CustomerReturnController::class)->only(['index', 'create', 'store', 'show']);

        // Stock Transfers
        Route::resource('transfers', StockTransferController::class);
        Route::post('transfers/{transfer}/approve', [StockTransferController::class, 'approve'])->name('transfers.approve');
        Route::post('transfers/{transfer}/ship', [StockTransferController::class, 'ship'])->name('transfers.ship');
        Route::post('transfers/{transfer}/receive', [StockTransferController::class, 'receive'])->name('transfers.receive');

        // Bin Transfers
        Route::resource('bin-transfers', BinTransferController::class)->only(['index', 'create', 'store', 'show']);

        // Stock Takes
        Route::resource('stock-takes', StockTakeController::class);
        Route::post('stock-takes/{stock_take}/start', [StockTakeController::class, 'startCount'])->name('stock-takes.start');
        Route::post('stock-takes/{stock_take}/submit', [StockTakeController::class, 'submitCount'])->name('stock-takes.submit');
        Route::post('stock-takes/{stock_take}/adjust', [StockTakeController::class, 'approveAdjustment'])->name('stock-takes.adjust');
    });

    // Reports Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('stock', [ReportController::class, 'stock'])->name('stock');
        Route::get('stock-card', [ReportController::class, 'stockCard'])->name('stock-card');
        Route::get('transactions', [ReportController::class, 'transactions'])->name('transactions');
    });

    // Settings Routes
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('general', [SettingsController::class, 'general'])->name('general');
        Route::post('general', [SettingsController::class, 'update'])->name('general.update');
    });
});



