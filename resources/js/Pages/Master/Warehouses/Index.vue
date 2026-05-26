<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Plus, Edit2, Trash2, Eye, Warehouse, User, MapPin, Layers } from 'lucide-vue-next';

const props = defineProps({
    warehouses: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const showDeleteConfirm = ref(false);
const warehouseToDelete = ref(null);
const deleting = ref(false);

watch(search, (value) => {
    router.get(route('master.warehouses.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
});

const confirmDelete = (warehouse) => {
    warehouseToDelete.value = warehouse;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!warehouseToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.warehouses.destroy', warehouseToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            warehouseToDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Daftar Gudang (Warehouse)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari gudang (kode, nama, pic)..." />
                </div>
                <Link
                    :href="route('master.warehouses.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Gudang</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Gudang</th>
                                <th class="px-6 py-4">PIC / Penanggung Jawab</th>
                                <th class="px-6 py-4 text-center">Jumlah Lokasi Rak</th>
                                <th class="px-6 py-4 text-center">Kapasitas Maks</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="warehouses.data.length === 0">
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <Warehouse class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data gudang</span>
                                        <span class="text-xs">Silakan tambahkan data gudang penyimpanan baru.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="warehouse in warehouses.data"
                                :key="warehouse.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-start space-x-3">
                                        <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-900">
                                            <Warehouse class="w-5 h-5" />
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 dark:text-white">{{ warehouse.nama }}</div>
                                            <div class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ warehouse.kode }}</div>
                                            <div class="flex items-center text-xs text-gray-400 gap-1 mt-1">
                                                <MapPin class="w-3.5 h-3.5" />
                                                <span class="truncate max-w-[200px]">{{ warehouse.alamat || '—' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1.5 text-sm font-semibold text-gray-700 dark:text-gray-300">
                                        <User class="w-4 h-4 text-gray-400" />
                                        <span>{{ warehouse.pic || '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                        <Layers class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ warehouse.locations_count ?? 0 }} Lokasi</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-mono font-semibold text-gray-800 dark:text-gray-200">
                                    {{ warehouse.kapasitas ? `${warehouse.kapasitas.toLocaleString('id-ID')} unit` : 'Tak Terbatas' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="warehouse.is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('master.warehouses.show', warehouse.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <Link
                                            :href="route('master.warehouses.edit', warehouse.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Edit2 class="w-4 h-4" />
                                        </Link>
                                        <button
                                            @click="confirmDelete(warehouse)"
                                            class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="warehouses.links" />
            </div>
        </div>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Gudang"
            message="Apakah Anda yakin ingin menghapus gudang ini? Gudang yang masih menyimpan stok barang aktif tidak akan dapat dihapus."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
