<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Plus, Edit2, Trash2, Eye, ArrowDownToLine, Calendar, DollarSign, User } from 'lucide-vue-next';

const props = defineProps({
    purchaseOrders: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const showDeleteConfirm = ref(false);
const poToDelete = ref(null);
const deleting = ref(false);

const applyFilters = () => {
    router.get(route('transactions.purchase-orders.index'), {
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

const confirmDelete = (po) => {
    poToDelete.value = po;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!poToDelete.value) return;
    deleting.value = true;
    router.delete(route('transactions.purchase-orders.destroy', poToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            poToDelete.value = null;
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

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Purchase Orders (PO)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center gap-2 w-full sm:max-w-md">
                    <div class="flex-1">
                        <SearchInput v-model="search" placeholder="Cari PO (nomor, supplier)..." />
                    </div>
                    <select
                        v-model="status"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                    >
                        <option value="">Semua Status</option>
                        <option value="draft">Draft</option>
                        <option value="dikirim">Dikirim / Disetujui</option>
                        <option value="sebagian_diterima">Sebagian</option>
                        <option value="selesai">Selesai</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <Link
                    :href="route('transactions.purchase-orders.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Buat PO Baru</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nomor PO</th>
                                <th class="px-6 py-4">Supplier</th>
                                <th class="px-6 py-4">Gudang Tujuan</th>
                                <th class="px-6 py-4">Tanggal PO</th>
                                <th class="px-6 py-4">Total Nilai</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="purchaseOrders.data.length === 0">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <ArrowDownToLine class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data Purchase Order</span>
                                        <span class="text-xs">Silakan buat dokumen Purchase Order baru.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="po in purchaseOrders.data"
                                :key="po.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ po.no_po }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">{{ po.supplier?.nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">PIC: {{ po.supplier?.kontak_person || '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-800 dark:text-gray-200">
                                    {{ po.warehouse?.nama }}
                                </td>
                                <td class="px-6 py-4 space-y-1">
                                    <div class="flex items-center text-xs text-gray-600 dark:text-gray-400 gap-1">
                                        <Calendar class="w-3.5 h-3.5" />
                                        <span>{{ formatDate(po.tanggal) }}</span>
                                    </div>
                                    <div v-if="po.tanggal_pengiriman" class="text-[10px] bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 px-2 py-0.5 rounded border border-blue-100 dark:border-blue-800 inline-block font-medium">
                                        Est: {{ formatDate(po.tanggal_pengiriman) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ formatCurrency(po.total) }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="po.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('transactions.purchase-orders.show', po.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                        <Link
                                            v-if="po.status === 'draft'"
                                            :href="route('transactions.purchase-orders.edit', po.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Edit2 class="w-4 h-4" />
                                        </Link>
                                        <button
                                            v-if="po.status === 'draft'"
                                            @click="confirmDelete(po)"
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

                <Pagination :links="purchaseOrders.links" />
            </div>
        </div>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Purchase Order"
            message="Apakah Anda yakin ingin menghapus PO draft ini? Tindakan ini tidak dapat dibatalkan."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
