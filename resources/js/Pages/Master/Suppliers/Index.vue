<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    suppliers: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const showDeleteConfirm = ref(false);
const supplierToDelete = ref(null);
const deleting = ref(false);

const applyFilters = () => {
    router.get(route('master.suppliers.index'), {
        search: search.value,
        status: status.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

watch([search, status], ([newSearch, newStatus]) => {
    const oldSearch = props.filters.search || '';
    const oldStatus = props.filters.status || '';

    if (
        String(newSearch) !== String(oldSearch) ||
        String(newStatus) !== String(oldStatus)
    ) {
        applyFilters();
    }
});

const confirmDelete = (supplier) => {
    supplierToDelete.value = supplier;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!supplierToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.suppliers.destroy', supplierToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            supplierToDelete.value = null;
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Supplier (Pemasok)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center gap-2 w-full sm:max-w-md">
                    <div class="flex-1">
                        <SearchInput v-model="search" placeholder="Cari supplier (kode, nama, kota)..." />
                    </div>
                    <select
                        v-model="status"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <Link
                    :href="route('master.suppliers.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <i class="fi fi-rr-add text-sm"></i>
                    <span>Tambah Supplier</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Supplier</th>
                                <th class="px-6 py-4">Kontak Person</th>
                                <th class="px-6 py-4">Hubungi</th>
                                <th class="px-6 py-4">Kota / Alamat</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="suppliers.data.length === 0">
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <i class="fi fi-rr-truck-side text-[32px] text-gray-300"></i>
                                        <span class="font-medium">Tidak ada data supplier</span>
                                        <span class="text-xs">Silakan tambahkan partner pemasok baru.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="supplier in suppliers.data"
                                :key="supplier.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div>
                                        <div class="font-semibold text-gray-900 dark:text-white">{{ supplier.nama }}</div>
                                        <div class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ supplier.kode }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                        {{ supplier.kontak_person || '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 space-y-1">
                                    <div v-if="supplier.telepon" class="flex items-center text-xs text-gray-600 dark:text-gray-400 gap-1.5 font-mono">
                                        <i class="fi fi-rr-phone text-xs text-gray-400"></i>
                                        <span>{{ supplier.telepon }}</span>
                                    </div>
                                    <div v-if="supplier.email" class="flex items-center text-xs text-gray-600 dark:text-gray-400 gap-1.5 font-mono">
                                        <i class="fi fi-rr-envelope text-xs text-gray-400"></i>
                                        <span>{{ supplier.email }}</span>
                                    </div>
                                    <div v-if="!supplier.telepon && !supplier.email" class="text-xs text-gray-400 italic">
                                        —
                                    </div>
                                 </td>
                                 <td class="px-6 py-4 max-w-xs truncate">
                                     <div class="flex items-start gap-1.5">
                                         <i class="fi fi-rr-marker text-[13px] text-gray-400 flex-shrink-0 mt-[3px]"></i>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">
                                            <span class="font-semibold">{{ supplier.kota }}</span>
                                            <p class="text-xs text-gray-400 truncate mt-0.5">{{ supplier.alamat || '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="supplier.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('master.suppliers.edit', supplier.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors flex items-center justify-center"
                                        >
                                            <i class="fi fi-rr-pencil text-sm"></i>
                                        </Link>
                                        <button
                                            @click="confirmDelete(supplier)"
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

                <Pagination :links="suppliers.links" />
            </div>
        </div>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Supplier"
            message="Apakah Anda yakin ingin menghapus data supplier ini? Seluruh riwayat transaksi (jika ada) mungkin akan terdampak."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
