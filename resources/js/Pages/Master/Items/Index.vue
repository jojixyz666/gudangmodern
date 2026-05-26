<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    items: { type: Object, required: true },
    categories: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');
const status = ref(props.filters.status || '');
const showFilters = ref(false);
const showDeleteConfirm = ref(false);
const itemToDelete = ref(null);
const deleting = ref(false);

const applyFilters = () => {
    router.get(route('master.items.index'), {
        search: search.value,
        category_id: categoryId.value,
        status: status.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

watch([search, categoryId, status], ([newSearch, newCatId, newStatus]) => {
    const oldSearch = props.filters.search || '';
    const oldCatId = props.filters.category_id || '';
    const oldStatus = props.filters.status || '';

    if (
        String(newSearch) !== String(oldSearch) ||
        String(newCatId) !== String(oldCatId) ||
        String(newStatus) !== String(oldStatus)
    ) {
        applyFilters();
    }
});

const confirmDelete = (item) => {
    itemToDelete.value = item;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!itemToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.items.destroy', itemToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            itemToDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        }
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2.5">
                <span class="w-1.5 h-5 bg-teal rounded-full"></span>
                <span class="text-lg font-bold text-gray-900 font-display leading-tight">Daftar Barang</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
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
                    <Link
                        :href="route('master.items.create')"
                        class="btn btn-primary btn-md cursor-pointer"
                    >
                        <i class="fi fi-rr-plus text-sm"></i>
                        <span>Tambah Barang</span>
                    </Link>
                </div>

                <!-- Advanced Filters -->
                <Transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div v-show="showFilters" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 pt-4 border-t border-gray-100">
                        <!-- Category Filter -->
                        <div>
                            <label for="filter_category" class="form-label">Kategori</label>
                            <select
                                id="filter_category"
                                v-model="categoryId"
                                class="input"
                            >
                                <option value="">Semua Kategori</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.nama }}</option>
                            </select>
                        </div>

                        <!-- Status Filter -->
                        <div>
                            <label for="filter_status" class="form-label">Status</label>
                            <select
                                id="filter_status"
                                v-model="status"
                                class="input"
                            >
                                <option value="">Semua Status</option>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- Table Card -->
            <div class="table-wrapper">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Kategori / Satuan</th>
                                <th class="px-6 py-4">Harga Beli</th>
                                <th class="px-6 py-4">Harga Jual</th>
                                <th class="px-6 py-4 text-center">Batas Stok</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="items.data.length === 0">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <i class="fi fi-rr-box text-[32px] text-gray-300"></i>
                                        <span class="font-medium">Tidak ada data barang</span>
                                        <span class="text-xs">Silakan tambahkan barang baru ke sistem.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="item in items.data"
                                :key="item.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400 border border-gray-200 dark:border-gray-600 overflow-hidden">
                                            <img v-if="item.foto" :src="item.foto" class="w-full h-full object-cover" />
                                            <i v-else class="fi fi-rr-box text-lg"></i>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                                <span>{{ item.nama }}</span>
                                            </div>
                                            <div class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ item.kode }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ item.category?.nama || '—' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Satuan: {{ item.unit?.nama }} ({{ item.unit?.singkatan }})</div>
                                </td>
                                <td class="px-6 py-4 text-sm font-mono text-gray-700 dark:text-gray-300">
                                    {{ formatCurrency(item.harga_beli) }}
                                </td>
                                <td class="px-6 py-4 text-sm font-mono text-gray-700 dark:text-gray-300">
                                    {{ formatCurrency(item.harga_jual) }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center space-x-1">
                                        <span class="text-xs px-2 py-0.5 bg-yellow-50 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded border border-yellow-200 dark:border-yellow-800">
                                            Min: {{ item.stok_minimum ?? 0 }}
                                        </span>
                                        <span class="text-xs px-2 py-0.5 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded border border-blue-200 dark:border-blue-800">
                                            Max: {{ item.stok_maksimum ?? 0 }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="item.is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('master.items.show', item.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors flex items-center justify-center"
                                        >
                                            <i class="fi fi-rr-eye text-sm"></i>
                                        </Link>
                                        <Link
                                            :href="route('master.items.edit', item.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors flex items-center justify-center"
                                        >
                                            <i class="fi fi-rr-pencil text-sm"></i>
                                        </Link>
                                        <button
                                            @click="confirmDelete(item)"
                                            class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors flex items-center justify-center"
                                        >
                                            <i class="fi fi-rr-trash text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="items.links" />
            </div>
        </div>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Barang"
            message="Apakah Anda yakin ingin menghapus barang ini? Barang yang masih memiliki riwayat stok atau mutasi transaksi tidak akan dapat dihapus."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
