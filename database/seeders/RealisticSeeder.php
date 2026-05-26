<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerReturn;
use App\Models\CustomerReturnItem;
use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Item;
use App\Models\Location;
use App\Models\PickingList;
use App\Models\PickingListItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockTake;
use App\Models\StockTakeItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class RealisticSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake('id_ID');

        DB::transaction(function () use ($faker) {
            $periodStart = Carbon::now()->subYears(3)->startOfYear();
            $periodEnd = Carbon::now();
            $randomDate = function () use ($faker, $periodStart, $periodEnd): Carbon {
                $timestamp = $faker->numberBetween($periodStart->timestamp, $periodEnd->timestamp);

                return Carbon::createFromTimestamp($timestamp);
            };

            $roles = Role::pluck('name')->all();

            $users = User::factory()->count(15)->create();
            foreach ($users as $user) {
                $role = Arr::random(array_values(array_diff($roles, ['super_admin'])));
                $user->assignRole($role);
            }

            $units = collect([
                ['nama' => 'Pieces', 'singkatan' => 'pcs'],
                ['nama' => 'Box', 'singkatan' => 'box'],
                ['nama' => 'Dus', 'singkatan' => 'dus'],
                ['nama' => 'Pack', 'singkatan' => 'pack'],
                ['nama' => 'Kilogram', 'singkatan' => 'kg'],
                ['nama' => 'Liter', 'singkatan' => 'ltr'],
            ])->map(fn ($u) => Unit::create($u));

            $unitByCode = $units->keyBy('singkatan');
            DB::table('unit_conversions')->insert([
                [
                    'unit_from_id' => $unitByCode['box']->id,
                    'unit_to_id' => $unitByCode['pcs']->id,
                    'factor' => 12,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'unit_from_id' => $unitByCode['dus']->id,
                    'unit_to_id' => $unitByCode['pcs']->id,
                    'factor' => 24,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'unit_from_id' => $unitByCode['pack']->id,
                    'unit_to_id' => $unitByCode['pcs']->id,
                    'factor' => 6,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $parentCategories = collect([
                'Elektronik',
                'Makanan',
                'Minuman',
                'Rumah Tangga',
                'Perawatan',
                'Bahan Bangunan',
            ])->map(fn ($name) => Category::create([
                'nama' => $name,
                'deskripsi' => $faker->sentence(),
                'is_active' => true,
            ]));

            $childCategories = collect([
                'Elektronik' => ['Aksesoris HP', 'Perangkat Jaringan', 'Audio', 'Komputer'],
                'Makanan' => ['Biskuit', 'Mi Instan', 'Bahan Pokok', 'Cemilan'],
                'Minuman' => ['Teh', 'Kopi', 'Susu', 'Minuman Ringan'],
                'Rumah Tangga' => ['Pembersih', 'Dapur', 'Kamar Mandi'],
                'Perawatan' => ['Perawatan Kulit', 'Perawatan Rambut', 'Kesehatan'],
                'Bahan Bangunan' => ['Cat', 'Perkakas', 'Listrik'],
            ])->flatMap(function (array $children, string $parentName) use ($parentCategories, $faker) {
                $parent = $parentCategories->firstWhere('nama', $parentName);

                return collect($children)->map(fn ($name) => Category::create([
                    'parent_id' => $parent?->id,
                    'nama' => $name,
                    'deskripsi' => $faker->sentence(),
                    'is_active' => true,
                ]));
            });

            $warehouses = collect();
            for ($i = 1; $i <= 3; $i++) {
                $warehouses->push(Warehouse::create([
                    'kode' => sprintf('WH-%02d', $i),
                    'nama' => "Gudang Utama {$i}",
                    'alamat' => $faker->address(),
                    'pic' => $faker->name(),
                    'kapasitas' => $faker->numberBetween(2000, 8000),
                    'is_active' => true,
                ]));
            }

            $locationsByWarehouse = [];
            foreach ($warehouses as $warehouse) {
                $locations = collect();
                foreach (['A', 'B'] as $zona) {
                    for ($rak = 1; $rak <= 3; $rak++) {
                        for ($kolom = 1; $kolom <= 3; $kolom++) {
                            for ($baris = 1; $baris <= 2; $baris++) {
                                $locations->push(Location::create([
                                    'warehouse_id' => $warehouse->id,
                                    'zona' => $zona,
                                    'rak' => str_pad((string) $rak, 2, '0', STR_PAD_LEFT),
                                    'kolom' => str_pad((string) $kolom, 2, '0', STR_PAD_LEFT),
                                    'baris' => str_pad((string) $baris, 2, '0', STR_PAD_LEFT),
                                    'kapasitas' => $faker->numberBetween(100, 500),
                                    'is_active' => true,
                                ]));
                            }
                        }
                    }
                }

                $locationsByWarehouse[$warehouse->id] = $locations;
            }

            $suppliers = collect();
            for ($i = 1; $i <= 40; $i++) {
                $suppliers->push(Supplier::create([
                    'kode' => sprintf('SUP-%04d', $i),
                    'nama' => $faker->company(),
                    'kontak_person' => $faker->name(),
                    'telepon' => $faker->phoneNumber(),
                    'email' => $faker->companyEmail(),
                    'alamat' => $faker->address(),
                    'kota' => $faker->city(),
                    'npwp' => $faker->numerify('##.###.###.#-###.###'),
                    'status' => $faker->randomElement(['aktif', 'nonaktif']),
                ]));
            }

            $customers = collect();
            for ($i = 1; $i <= 100; $i++) {
                $customers->push(Customer::create([
                    'kode' => sprintf('CUS-%04d', $i),
                    'nama' => $faker->company(),
                    'kontak_person' => $faker->name(),
                    'telepon' => $faker->phoneNumber(),
                    'email' => $faker->companyEmail(),
                    'alamat' => $faker->address(),
                    'kota' => $faker->city(),
                    'npwp' => $faker->numerify('##.###.###.#-###.###'),
                    'tipe' => $faker->randomElement(['retail', 'grosir', 'distributor']),
                    'status' => $faker->randomElement(['aktif', 'nonaktif']),
                ]));
            }

            $categories = $childCategories->isEmpty() ? $parentCategories : $childCategories;
            $items = collect();
            for ($i = 1; $i <= 300; $i++) {
                $hargaBeli = $faker->numberBetween(2000, 250000);
                $hargaJual = (int) round($hargaBeli * $faker->randomFloat(2, 1.2, 1.6));

                $items->push(Item::create([
                    'kode' => sprintf('SKU-%04d', $i),
                    'nama' => Str::title($faker->words($faker->numberBetween(2, 4), true)),
                    'category_id' => $categories->random()->id,
                    'unit_id' => $units->random()->id,
                    'harga_beli' => $hargaBeli,
                    'harga_jual' => $hargaJual,
                    'stok_minimum' => $faker->numberBetween(5, 25),
                    'stok_maksimum' => $faker->numberBetween(60, 240),
                    'berat' => $faker->randomFloat(3, 0.1, 6.0),
                    'dimensi' => $faker->numberBetween(5, 60) . 'x' . $faker->numberBetween(5, 60) . 'x' . $faker->numberBetween(5, 60) . ' cm',
                    'deskripsi' => $faker->sentence(12),
                    'foto' => null,
                    'is_active' => $faker->boolean(92),
                ]));
            }

            $allUsers = User::pluck('id')->all();
            $stockMap = [];
            $balanceMap = [];

            $addStock = function (int $itemId, int $warehouseId, ?int $locationId, int $qty) use (&$stockMap): void {
                $key = implode('|', [$itemId, $warehouseId, $locationId ?? 0]);
                $stockMap[$key] = ($stockMap[$key] ?? 0) + $qty;
                if ($stockMap[$key] < 0) {
                    $stockMap[$key] = 0;
                }
            };

            $addMovement = function (array $data) use (&$balanceMap): void {
                $balanceKey = implode('|', [$data['item_id'], $data['warehouse_id']]);
                $current = $balanceMap[$balanceKey] ?? 0;
                $next = $current + $data['qty_in'] - $data['qty_out'];
                $balanceMap[$balanceKey] = $next;

                StockMovement::create(array_merge($data, ['qty_balance' => $next]));
            };

            foreach ($items as $item) {
                $warehouse = $warehouses->random();
                $location = $locationsByWarehouse[$warehouse->id]->random();
                $qty = $faker->numberBetween(30, 250);
                $createdBy = Arr::random($allUsers);

                $addStock($item->id, $warehouse->id, $location->id, $qty);
                $addMovement([
                    'item_id' => $item->id,
                    'warehouse_id' => $warehouse->id,
                    'type' => 'adjustment',
                    'reference_type' => 'InitialStock',
                    'reference_id' => null,
                    'qty_in' => $qty,
                    'qty_out' => 0,
                    'unit_id' => $item->unit_id,
                    'harga' => $item->harga_beli,
                    'batch' => null,
                    'expired_at' => null,
                    'created_by' => $createdBy,
                ]);
            }

            $purchaseOrders = collect();
            for ($i = 1; $i <= 120; $i++) {
                $status = $faker->randomElement(['draft', 'dikirim', 'sebagian_diterima', 'selesai']);
                $tanggal = $randomDate();

                $po = PurchaseOrder::create([
                    'no_po' => 'PO-' . $tanggal->format('Ymd') . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'supplier_id' => $suppliers->random()->id,
                    'warehouse_id' => $warehouses->random()->id,
                    'tanggal' => $tanggal,
                    'tanggal_pengiriman' => $tanggal->copy()->addDays($faker->numberBetween(2, 12)),
                    'status' => $status,
                    'total' => 0,
                    'catatan' => $faker->optional()->sentence(),
                    'approved_by' => $faker->boolean(70) ? Arr::random($allUsers) : null,
                    'created_by' => Arr::random($allUsers),
                ]);

                $lineCount = $faker->numberBetween(3, 8);
                $selectedItems = $items->random($lineCount);
                $total = 0;

                foreach ($selectedItems as $item) {
                    $qtyOrder = $faker->numberBetween(20, 180);
                    $harga = $item->harga_beli;
                    $qtyReceived = $status === 'selesai'
                        ? $qtyOrder
                        : ($status === 'sebagian_diterima' ? $faker->numberBetween(0, $qtyOrder) : 0);

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'item_id' => $item->id,
                        'qty_order' => $qtyOrder,
                        'qty_received' => $qtyReceived,
                        'unit_id' => $item->unit_id,
                        'harga_beli' => $harga,
                    ]);

                    $total += $qtyOrder * $harga;
                }

                $po->update(['total' => $total]);
                $purchaseOrders->push($po);
            }

            $goodsReceipts = collect();
            foreach ($purchaseOrders as $po) {
                if (!in_array($po->status, ['sebagian_diterima', 'selesai'], true)) {
                    continue;
                }

                $receiptCount = $po->status === 'sebagian_diterima' ? $faker->numberBetween(1, 2) : 1;
                for ($r = 1; $r <= $receiptCount; $r++) {
                    $grDate = Carbon::parse($po->tanggal)->addDays($faker->numberBetween(2, 10));
                    $gr = GoodsReceipt::create([
                        'no_gr' => 'GR-' . $grDate->format('Ymd') . '-' . Str::upper(Str::random(4)),
                        'purchase_order_id' => $po->id,
                        'warehouse_id' => $po->warehouse_id,
                        'tanggal' => $grDate,
                        'status' => 'dikonfirmasi',
                        'catatan' => $faker->optional()->sentence(),
                        'created_by' => Arr::random($allUsers),
                    ]);

                    foreach ($po->items as $poItem) {
                        if ($poItem->qty_order <= 0) {
                            continue;
                        }

                        $qtyReceived = $po->status === 'selesai'
                            ? $poItem->qty_order
                            : $faker->numberBetween(0, $poItem->qty_order);
                        if ($qtyReceived <= 0) {
                            continue;
                        }

                        $location = $locationsByWarehouse[$po->warehouse_id]->random();
                        $expiredAt = $faker->boolean(30) ? Carbon::now()->addDays($faker->numberBetween(60, 360)) : null;

                        GoodsReceiptItem::create([
                            'goods_receipt_id' => $gr->id,
                            'purchase_order_item_id' => $poItem->id,
                            'item_id' => $poItem->item_id,
                            'qty_received' => $qtyReceived,
                            'unit_id' => $poItem->unit_id,
                            'location_id' => $location->id,
                            'batch' => 'BATCH-' . $grDate->format('Ym') . '-' . str_pad((string) $faker->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
                            'expired_at' => $expiredAt,
                        ]);

                        $addStock($poItem->item_id, $po->warehouse_id, $location->id, $qtyReceived);
                        $addMovement([
                            'item_id' => $poItem->item_id,
                            'warehouse_id' => $po->warehouse_id,
                            'type' => 'in',
                            'reference_type' => GoodsReceipt::class,
                            'reference_id' => $gr->id,
                            'qty_in' => $qtyReceived,
                            'qty_out' => 0,
                            'unit_id' => $poItem->unit_id,
                            'harga' => $poItem->harga_beli,
                            'batch' => null,
                            'expired_at' => $expiredAt,
                            'created_by' => $gr->created_by,
                        ]);
                    }

                    $goodsReceipts->push($gr);
                }
            }

            $salesOrders = collect();
            for ($i = 1; $i <= 180; $i++) {
                $status = $faker->randomElement(['draft', 'disetujui', 'diproses', 'dikirim', 'selesai']);
                $tanggal = $randomDate();

                $so = SalesOrder::create([
                    'no_so' => 'SO-' . $tanggal->format('Ymd') . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'customer_id' => $customers->random()->id,
                    'warehouse_id' => $warehouses->random()->id,
                    'tanggal' => $tanggal,
                    'alamat_pengiriman' => $faker->address(),
                    'status' => $status,
                    'total' => 0,
                    'catatan' => $faker->optional()->sentence(),
                    'approved_by' => $faker->boolean(70) ? Arr::random($allUsers) : null,
                    'created_by' => Arr::random($allUsers),
                ]);

                $lineCount = $faker->numberBetween(2, 6);
                $selectedItems = $items->random($lineCount);
                $total = 0;

                foreach ($selectedItems as $item) {
                    $qtyOrder = $faker->numberBetween(5, 60);
                    $qtySent = in_array($status, ['dikirim', 'selesai'], true) ? $qtyOrder : 0;

                    SalesOrderItem::create([
                        'sales_order_id' => $so->id,
                        'item_id' => $item->id,
                        'qty_order' => $qtyOrder,
                        'qty_sent' => $qtySent,
                        'unit_id' => $item->unit_id,
                        'harga_jual' => $item->harga_jual,
                    ]);

                    $total += $qtyOrder * $item->harga_jual;
                }

                $so->update(['total' => $total]);
                $salesOrders->push($so);
            }

            $pickingLists = collect();
            foreach ($salesOrders as $so) {
                if (!in_array($so->status, ['diproses', 'dikirim', 'selesai'], true)) {
                    continue;
                }

                $pl = PickingList::create([
                    'no_pl' => 'PL-' . $so->tanggal->format('Ymd') . '-' . Str::upper(Str::random(4)),
                    'sales_order_id' => $so->id,
                    'tanggal' => $so->tanggal->copy()->addDays($faker->numberBetween(0, 2)),
                    'status' => $so->status === 'diproses' ? 'diproses' : 'selesai',
                    'created_by' => Arr::random($allUsers),
                ]);

                foreach ($so->items as $soItem) {
                    $location = $locationsByWarehouse[$so->warehouse_id]->random();
                    $qtyPick = $soItem->qty_order;
                    $qtyActual = $so->status === 'diproses' ? 0 : $qtyPick;

                    PickingListItem::create([
                        'picking_list_id' => $pl->id,
                        'sales_order_item_id' => $soItem->id,
                        'item_id' => $soItem->item_id,
                        'location_id' => $location->id,
                        'qty_pick' => $qtyPick,
                        'qty_actual' => $qtyActual,
                        'unit_id' => $soItem->unit_id,
                    ]);
                }

                $pickingLists->push($pl);

                if (!in_array($so->status, ['dikirim', 'selesai'], true)) {
                    continue;
                }

                $do = DeliveryOrder::create([
                    'no_do' => 'DO-' . $so->tanggal->format('Ymd') . '-' . Str::upper(Str::random(4)),
                    'picking_list_id' => $pl->id,
                    'customer_id' => $so->customer_id,
                    'tanggal' => $so->tanggal->copy()->addDays($faker->numberBetween(1, 4)),
                    'no_resi' => Str::upper(Str::random(10)),
                    'kurir' => $faker->randomElement(['JNE', 'JNT', 'SiCepat', 'POS', 'Internal']),
                    'nama_kendaraan' => $faker->randomElement(['Grand Max', 'L300', 'Truk Engkel', 'Box Kecil']),
                    'status' => $so->status === 'selesai' ? 'diterima' : 'dikirim',
                    'created_by' => Arr::random($allUsers),
                ]);

                foreach ($so->items as $soItem) {
                    $qtyOut = $soItem->qty_sent;
                    if ($qtyOut <= 0) {
                        continue;
                    }

                    $location = $locationsByWarehouse[$so->warehouse_id]->random();
                    $addStock($soItem->item_id, $so->warehouse_id, $location->id, -$qtyOut);
                    $addMovement([
                        'item_id' => $soItem->item_id,
                        'warehouse_id' => $so->warehouse_id,
                        'type' => 'out',
                        'reference_type' => DeliveryOrder::class,
                        'reference_id' => $do->id,
                        'qty_in' => 0,
                        'qty_out' => $qtyOut,
                        'unit_id' => $soItem->unit_id,
                        'harga' => $soItem->harga_jual,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => $do->created_by,
                    ]);
                }
            }

            $stockTransfers = collect();
            for ($i = 1; $i <= 30; $i++) {
                [$fromWarehouse, $toWarehouse] = $warehouses->random(2)->values();
                $tanggal = $randomDate();

                $transfer = StockTransfer::create([
                    'no_transfer' => 'TRF-' . $tanggal->format('Ymd') . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'warehouse_from_id' => $fromWarehouse->id,
                    'warehouse_to_id' => $toWarehouse->id,
                    'tanggal' => $tanggal,
                    'status' => $faker->randomElement(['disetujui', 'dalam_perjalanan', 'diterima']),
                    'catatan' => $faker->optional()->sentence(),
                    'approved_by' => Arr::random($allUsers),
                    'created_by' => Arr::random($allUsers),
                ]);

                $itemLines = $items->random($faker->numberBetween(2, 5));
                foreach ($itemLines as $item) {
                    $qty = $faker->numberBetween(5, 40);
                    $fromLocation = $locationsByWarehouse[$fromWarehouse->id]->random();
                    $toLocation = $locationsByWarehouse[$toWarehouse->id]->random();

                    StockTransferItem::create([
                        'stock_transfer_id' => $transfer->id,
                        'item_id' => $item->id,
                        'qty' => $qty,
                        'unit_id' => $item->unit_id,
                        'location_from_id' => $fromLocation->id,
                        'location_to_id' => $toLocation->id,
                    ]);

                    $addStock($item->id, $fromWarehouse->id, $fromLocation->id, -$qty);
                    $addStock($item->id, $toWarehouse->id, $toLocation->id, $qty);

                    $addMovement([
                        'item_id' => $item->id,
                        'warehouse_id' => $fromWarehouse->id,
                        'type' => 'transfer_out',
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'qty_in' => 0,
                        'qty_out' => $qty,
                        'unit_id' => $item->unit_id,
                        'harga' => $item->harga_beli,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => $transfer->created_by,
                    ]);
                    $addMovement([
                        'item_id' => $item->id,
                        'warehouse_id' => $toWarehouse->id,
                        'type' => 'transfer_in',
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'qty_in' => $qty,
                        'qty_out' => 0,
                        'unit_id' => $item->unit_id,
                        'harga' => $item->harga_beli,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => $transfer->created_by,
                    ]);
                }

                $stockTransfers->push($transfer);
            }

            $stockTakes = collect();
            for ($i = 1; $i <= 12; $i++) {
                $warehouse = $warehouses->random();
                $tanggalMulai = $randomDate();
                $stockTake = StockTake::create([
                    'no_opname' => 'OP-' . $tanggalMulai->format('Ymd') . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'warehouse_id' => $warehouse->id,
                    'metode' => $faker->randomElement(['full', 'cycle_count']),
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalMulai->copy()->addDays($faker->numberBetween(1, 3)),
                    'status' => 'selesai',
                    'created_by' => Arr::random($allUsers),
                ]);

                $sampleItems = $items->random(20);
                foreach ($sampleItems as $item) {
                    $location = $locationsByWarehouse[$warehouse->id]->random();
                    $key = implode('|', [$item->id, $warehouse->id, $location->id]);
                    $qtySistem = $stockMap[$key] ?? $faker->numberBetween(0, 80);
                    $qtyFisik = max(0, $qtySistem + $faker->numberBetween(-5, 5));
                    $selisih = $qtyFisik - $qtySistem;

                    StockTakeItem::create([
                        'stock_take_id' => $stockTake->id,
                        'item_id' => $item->id,
                        'location_id' => $location->id,
                        'qty_sistem' => $qtySistem,
                        'qty_fisik' => $qtyFisik,
                        'qty_selisih' => $selisih,
                        'catatan' => $selisih === 0 ? null : 'Selisih saat opname',
                    ]);

                    if ($selisih !== 0) {
                        StockAdjustment::create([
                            'stock_take_id' => $stockTake->id,
                            'item_id' => $item->id,
                            'warehouse_id' => $warehouse->id,
                            'adjustment_qty' => $selisih,
                            'reason' => 'Penyesuaian hasil opname',
                            'approved_by' => Arr::random($allUsers),
                        ]);

                        $addStock($item->id, $warehouse->id, $location->id, $selisih);
                        $addMovement([
                            'item_id' => $item->id,
                            'warehouse_id' => $warehouse->id,
                            'type' => 'adjustment',
                            'reference_type' => StockTake::class,
                            'reference_id' => $stockTake->id,
                            'qty_in' => $selisih > 0 ? $selisih : 0,
                            'qty_out' => $selisih < 0 ? abs($selisih) : 0,
                            'unit_id' => $item->unit_id,
                            'harga' => $item->harga_beli,
                            'batch' => null,
                            'expired_at' => null,
                            'created_by' => $stockTake->created_by,
                        ]);
                    }
                }

                $stockTakes->push($stockTake);
            }

            $supplierReturns = collect();
            $sampleGoodsReceipts = $goodsReceipts->count() > 0
                ? $goodsReceipts->random(min(10, $goodsReceipts->count()))
                : collect();
            if (!$sampleGoodsReceipts instanceof \Illuminate\Support\Collection) {
                $sampleGoodsReceipts = collect([$sampleGoodsReceipts]);
            }

            foreach ($sampleGoodsReceipts as $gr) {
                $tanggal = Carbon::parse($gr->tanggal)->addDays($faker->numberBetween(3, 10));
                $retur = SupplierReturn::create([
                    'no_retur' => 'SR-' . $tanggal->format('Ymd') . '-' . Str::upper(Str::random(4)),
                    'goods_receipt_id' => $gr->id,
                    'supplier_id' => $purchaseOrders->firstWhere('id', $gr->purchase_order_id)->supplier_id,
                    'tanggal' => $tanggal,
                    'alasan' => $faker->randomElement(['Barang rusak', 'Kelebihan kirim', 'Batch salah']),
                    'status' => $faker->randomElement(['disetujui', 'dikirim', 'selesai']),
                    'created_by' => Arr::random($allUsers),
                ]);

                if ($gr->items->isEmpty()) {
                    continue;
                }

                $sampleGrItems = $gr->items->random(min(2, $gr->items->count()));
                if (!$sampleGrItems instanceof \Illuminate\Support\Collection) {
                    $sampleGrItems = collect([$sampleGrItems]);
                }

                foreach ($sampleGrItems as $grItem) {
                    $qty = max(1, (int) floor($grItem->qty_received * $faker->randomFloat(2, 0.05, 0.2)));

                    SupplierReturnItem::create([
                        'supplier_return_id' => $retur->id,
                        'item_id' => $grItem->item_id,
                        'qty' => $qty,
                        'unit_id' => $grItem->unit_id,
                        'catatan' => $faker->optional()->sentence(),
                    ]);

                    $locationId = $grItem->location_id;
                    $addStock($grItem->item_id, $gr->warehouse_id, $locationId, -$qty);
                    $addMovement([
                        'item_id' => $grItem->item_id,
                        'warehouse_id' => $gr->warehouse_id,
                        'type' => 'out',
                        'reference_type' => SupplierReturn::class,
                        'reference_id' => $retur->id,
                        'qty_in' => 0,
                        'qty_out' => $qty,
                        'unit_id' => $grItem->unit_id,
                        'harga' => $items->firstWhere('id', $grItem->item_id)->harga_beli,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => $retur->created_by,
                    ]);
                }

                $supplierReturns->push($retur);
            }

            $customerReturns = collect();
            $deliveryOrders = DeliveryOrder::all();
            $sampleDeliveryOrders = $deliveryOrders->count() > 0
                ? $deliveryOrders->random(min(10, $deliveryOrders->count()))
                : collect();
            if (!$sampleDeliveryOrders instanceof \Illuminate\Support\Collection) {
                $sampleDeliveryOrders = collect([$sampleDeliveryOrders]);
            }

            foreach ($sampleDeliveryOrders as $delivery) {
                $tanggal = Carbon::parse($delivery->tanggal)->addDays($faker->numberBetween(2, 6));
                $retur = CustomerReturn::create([
                    'no_retur' => 'CR-' . $tanggal->format('Ymd') . '-' . Str::upper(Str::random(4)),
                    'delivery_order_id' => $delivery->id,
                    'customer_id' => $delivery->customer_id,
                    'tanggal' => $tanggal,
                    'alasan' => $faker->randomElement(['Kemasan rusak', 'Salah kirim', 'Barang cacat']),
                    'kondisi' => $faker->randomElement(['baik', 'rusak']),
                    'status' => $faker->randomElement(['disetujui', 'diterima', 'selesai']),
                    'created_by' => Arr::random($allUsers),
                ]);

                $salesOrder = SalesOrder::find($delivery->pickingList->sales_order_id);
                if ($salesOrder->items->isEmpty()) {
                    continue;
                }

                $sampleSoItems = $salesOrder->items->random(min(2, $salesOrder->items->count()));
                if (!$sampleSoItems instanceof \Illuminate\Support\Collection) {
                    $sampleSoItems = collect([$sampleSoItems]);
                }

                foreach ($sampleSoItems as $soItem) {
                    $qty = max(1, (int) floor($soItem->qty_order * $faker->randomFloat(2, 0.05, 0.2)));

                    CustomerReturnItem::create([
                        'customer_return_id' => $retur->id,
                        'item_id' => $soItem->item_id,
                        'qty' => $qty,
                        'unit_id' => $soItem->unit_id,
                        'kondisi' => $retur->kondisi,
                        'catatan' => $faker->optional()->sentence(),
                    ]);

                    $warehouseId = $salesOrder->warehouse_id;
                    $location = $locationsByWarehouse[$warehouseId]->random();
                    $addStock($soItem->item_id, $warehouseId, $location->id, $qty);
                    $addMovement([
                        'item_id' => $soItem->item_id,
                        'warehouse_id' => $warehouseId,
                        'type' => 'in',
                        'reference_type' => CustomerReturn::class,
                        'reference_id' => $retur->id,
                        'qty_in' => $qty,
                        'qty_out' => 0,
                        'unit_id' => $soItem->unit_id,
                        'harga' => $items->firstWhere('id', $soItem->item_id)->harga_beli,
                        'batch' => null,
                        'expired_at' => null,
                        'created_by' => $retur->created_by,
                    ]);
                }

                $customerReturns->push($retur);
            }

            foreach ($stockMap as $key => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                [$itemId, $warehouseId, $locationId] = array_map('intval', explode('|', $key));

                Stock::create([
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $locationId === 0 ? null : $locationId,
                    'qty' => $qty,
                    'unit_id' => $items->firstWhere('id', $itemId)->unit_id,
                ]);
            }

            $activityRows = [];
            $resolveLogTime = function ($model) use ($faker): Carbon {
                $createdAt = $model->getAttribute('created_at');
                if ($createdAt) {
                    return $createdAt instanceof Carbon ? $createdAt : Carbon::parse($createdAt);
                }

                $tanggal = $model->getAttribute('tanggal');
                if ($tanggal) {
                    return $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);
                }

                return now()->subDays($faker->numberBetween(0, 90));
            };
            $pushLog = function ($model, string $action, ?array $oldValues, ?array $newValues, ?int $userId) use (&$activityRows, $faker, $resolveLogTime): void {
                $activityRows[] = [
                    'user_id' => $userId,
                    'action' => $action,
                    'model_type' => get_class($model),
                    'model_id' => $model->id,
                    'old_values' => $oldValues ? json_encode($oldValues) : null,
                    'new_values' => $newValues ? json_encode($newValues) : null,
                    'ip_address' => $faker->ipv4(),
                    'user_agent' => $faker->userAgent(),
                    'created_at' => $resolveLogTime($model)->format('Y-m-d H:i:s'),
                ];
            };

            foreach ($items as $item) {
                $pushLog($item, 'create', null, ['kode' => $item->kode, 'nama' => $item->nama], Arr::random($allUsers));
            }
            foreach ($suppliers as $supplier) {
                $pushLog($supplier, 'create', null, ['kode' => $supplier->kode, 'nama' => $supplier->nama], Arr::random($allUsers));
            }
            foreach ($customers as $customer) {
                $pushLog($customer, 'create', null, ['kode' => $customer->kode, 'nama' => $customer->nama], Arr::random($allUsers));
            }
            foreach ($purchaseOrders as $po) {
                $pushLog($po, 'create', null, ['status' => $po->status, 'total' => $po->total], $po->created_by);
                if ($po->status !== 'draft') {
                    $pushLog($po, 'update', ['status' => 'draft'], ['status' => $po->status], $po->approved_by ?? $po->created_by);
                }
            }
            foreach ($goodsReceipts as $gr) {
                $pushLog($gr, 'create', null, ['status' => $gr->status], $gr->created_by);
            }
            foreach ($salesOrders as $so) {
                $pushLog($so, 'create', null, ['status' => $so->status, 'total' => $so->total], $so->created_by);
                if (!in_array($so->status, ['draft', 'disetujui'], true)) {
                    $pushLog($so, 'update', ['status' => 'disetujui'], ['status' => $so->status], $so->approved_by ?? $so->created_by);
                }
            }
            foreach ($pickingLists as $pl) {
                $pushLog($pl, 'create', null, ['status' => $pl->status], $pl->created_by);
            }
            foreach ($deliveryOrders as $deliveryOrder) {
                $pushLog($deliveryOrder, 'create', null, ['status' => $deliveryOrder->status], $deliveryOrder->created_by);
            }
            foreach ($stockTransfers as $transfer) {
                $pushLog($transfer, 'create', null, ['status' => $transfer->status], $transfer->created_by);
            }
            foreach ($stockTakes as $stockTake) {
                $pushLog($stockTake, 'create', null, ['status' => $stockTake->status], $stockTake->created_by);
            }
            foreach ($supplierReturns as $supplierReturn) {
                $pushLog($supplierReturn, 'create', null, ['status' => $supplierReturn->status], $supplierReturn->created_by);
            }
            foreach ($customerReturns as $customerReturn) {
                $pushLog($customerReturn, 'create', null, ['status' => $customerReturn->status], $customerReturn->created_by);
            }

            foreach (array_chunk($activityRows, 500) as $chunk) {
                DB::table('activity_logs')->insert($chunk);
            }
        });
    }
}
