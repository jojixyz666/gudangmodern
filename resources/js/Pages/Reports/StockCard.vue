<script setup>
import { ref, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    items: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    movements: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const itemId = ref(props.filters.item_id || '');
const warehouseId = ref(props.filters.warehouse_id || '');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const applyFilters = () => {
    router.get(route('reports.stock-card'), {
        item_id: itemId.value,
        warehouse_id: warehouseId.value,
        start_date: startDate.value,
        end_date: endDate.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

watch([itemId, warehouseId, startDate, endDate], ([newItemId, newWarehouseId, newStartDate, newEndDate]) => {
    const oldItemId = props.filters.item_id || '';
    const oldWarehouseId = props.filters.warehouse_id || '';
    const oldStartDate = props.filters.start_date || '';
    const oldEndDate = props.filters.end_date || '';

    if (
        String(newItemId) !== String(oldItemId) ||
        String(newWarehouseId) !== String(oldWarehouseId) ||
        String(newStartDate) !== String(oldStartDate) ||
        String(newEndDate) !== String(oldEndDate)
    ) {
        applyFilters();
    }
});

const selectedItem = computed(() => props.items.find((item) => String(item.id) === String(itemId.value)));

const movementLabel = (movement) => {
    const map = {
        'App\\Models\\PurchaseOrder': 'Purchase Order',
        'App\\Models\\GoodsReceipt': 'Penerimaan Barang',
        'App\\Models\\SupplierReturn': 'Retur Supplier',
        'App\\Models\\SalesOrder': 'Sales Order',
        'App\\Models\\DeliveryOrder': 'Delivery Order',
        'App\\Models\\CustomerReturn': 'Retur Pelanggan',
        'App\\Models\\StockTransfer': 'Transfer Stok',
        'App\\Models\\StockTake': 'Stok Opname',
    };

    return map[movement.reference_type] || 'Mutasi Stok';
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2.5">
                <span class="w-1.5 h-5 bg-teal rounded-full"></span>
                <span class="text-lg font-bold text-gray-900 font-display leading-tight">Kartu Stok</span>
            </div>
        </template>

        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="form-label" for="filter_item">Barang</label>
                        <select id="filter_item" v-model="itemId" class="input">
                            <option value="">Pilih Barang</option>
                            <option v-for="item in items" :key="item.id" :value="item.id">
                                {{ item.nama }} ({{ item.kode }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="filter_warehouse">Gudang</label>
                        <select id="filter_warehouse" v-model="warehouseId" class="input">
                            <option value="">Semua Gudang</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                {{ warehouse.nama }} ({{ warehouse.kode }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="filter_start">Tanggal Mulai</label>
                        <input id="filter_start" v-model="startDate" type="date" class="input" />
                    </div>
                    <div>
                        <label class="form-label" for="filter_end">Tanggal Akhir</label>
                        <input id="filter_end" v-model="endDate" type="date" class="input" />
                    </div>
                </div>

                <div v-if="selectedItem" class="flex items-center gap-3 text-sm text-gray-600">
                    <i class="fi fi-rr-clipboard-list"></i>
                    <span>Menampilkan kartu stok untuk <strong>{{ selectedItem.nama }}</strong>.</span>
                </div>
            </div>

            <div class="table-wrapper">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Tanggal</th>
                                <th class="px-6 py-4">Referensi</th>
                                <th class="px-6 py-4">Gudang</th>
                                <th class="px-6 py-4 text-center">In</th>
                                <th class="px-6 py-4 text-center">Out</th>
                                <th class="px-6 py-4 text-center">Saldo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="movements.data.length === 0">
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <i class="fi fi-rr-clipboard-list text-[32px] text-gray-300"></i>
                                        <span class="font-medium">Belum ada mutasi</span>
                                        <span class="text-xs">Pilih barang untuk menampilkan kartu stok.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="movement in movements.data"
                                :key="movement.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ new Date(movement.created_at).toLocaleDateString('id-ID') }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ new Date(movement.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ movementLabel(movement) }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ movement.type === 'in' ? 'Masuk' : 'Keluar' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-700 dark:text-gray-300">{{ movement.warehouse?.nama || '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-semibold text-green-700">
                                    {{ movement.qty_in || 0 }}
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-semibold text-red-600">
                                    {{ movement.qty_out || 0 }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ movement.qty_balance }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ movement.item?.unit?.nama || '—' }}</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :links="movements.links" class="p-4" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
