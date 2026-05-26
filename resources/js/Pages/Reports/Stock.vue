<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';

const props = defineProps({
    stocks: { type: Object, required: true },
    warehouses: { type: Array, required: true },
    categories: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const warehouseId = ref(props.filters.warehouse_id || '');
const categoryId = ref(props.filters.category_id || '');
const showFilters = ref(false);

const applyFilters = () => {
    router.get(route('reports.stock'), {
        search: search.value,
        warehouse_id: warehouseId.value,
        category_id: categoryId.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

watch([search, warehouseId, categoryId], ([newSearch, newWarehouseId, newCategoryId]) => {
    const oldSearch = props.filters.search || '';
    const oldWarehouseId = props.filters.warehouse_id || '';
    const oldCategoryId = props.filters.category_id || '';

    if (
        String(newSearch) !== String(oldSearch) ||
        String(newWarehouseId) !== String(oldWarehouseId) ||
        String(newCategoryId) !== String(oldCategoryId)
    ) {
        applyFilters();
    }
});

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
}).format(value || 0);
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2.5">
                <span class="w-1.5 h-5 bg-teal rounded-full"></span>
                <span class="text-lg font-bold text-gray-900 font-display leading-tight">Laporan Stok</span>
            </div>
        </template>

        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-2.5 w-full sm:max-w-md">
                        <div class="flex-1">
                            <SearchInput v-model="search" placeholder="Cari barang (kode atau nama)..." />
                        </div>
                        <button
                            @click="showFilters = !showFilters"
                            class="btn btn-outline btn-md cursor-pointer"
                        >
                            <i class="fi fi-rr-settings-sliders text-xs"></i>
                            <span>Filter</span>
                        </button>
                    </div>
                </div>

                <Transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div v-show="showFilters" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 pt-4 border-t border-gray-100">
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
                            <label class="form-label" for="filter_category">Kategori</label>
                            <select id="filter_category" v-model="categoryId" class="input">
                                <option value="">Semua Kategori</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">
                                    {{ category.nama }}
                                </option>
                            </select>
                        </div>
                    </div>
                </Transition>
            </div>

            <div class="table-wrapper">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Gudang</th>
                                <th class="px-6 py-4">Kategori</th>
                                <th class="px-6 py-4 text-center">Qty</th>
                                <th class="px-6 py-4 text-right">Nilai Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="stocks.data.length === 0">
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <i class="fi fi-rr-chart-histogram text-[32px] text-gray-300"></i>
                                        <span class="font-medium">Tidak ada data stok</span>
                                        <span class="text-xs">Sesuaikan filter atau pastikan stok sudah tersedia.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="stock in stocks.data"
                                :key="`${stock.item_id}-${stock.warehouse_id}`"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ stock.item_nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 font-mono">{{ stock.item_kode }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ stock.warehouse_nama }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-300">{{ stock.category_nama || '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ stock.qty }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ stock.unit_nama || '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ formatCurrency(stock.qty * stock.harga_beli) }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        HPP: {{ formatCurrency(stock.harga_beli) }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :links="stocks.links" class="p-4" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
