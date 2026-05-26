<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Plus, Eye, ArrowUpFromLine, Calendar, DollarSign } from 'lucide-vue-next';

const props = defineProps({
    salesOrders: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');

const applyFilters = () => {
    router.get(route('transactions.sales-orders.index'), {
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Sales Orders (SO)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center gap-2 w-full sm:max-w-md">
                    <div class="flex-1">
                        <SearchInput v-model="search" placeholder="Cari SO (nomor, customer)..." />
                    </div>
                    <select
                        v-model="status"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                    >
                        <option value="">Semua Status</option>
                        <option value="draft">Draft</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="diproses">Diproses Picking</option>
                        <option value="dikirim">Dikirim</option>
                        <option value="selesai">Selesai</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <Link
                    :href="route('transactions.sales-orders.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Buat SO Baru</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nomor SO</th>
                                <th class="px-6 py-4">Customer / Outlet</th>
                                <th class="px-6 py-4">Asal Gudang</th>
                                <th class="px-6 py-4">Tanggal SO</th>
                                <th class="px-6 py-4">Total Nilai</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="salesOrders.data.length === 0">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <ArrowUpFromLine class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data Sales Order</span>
                                        <span class="text-xs">Silakan terbitkan Sales Order penjualan baru.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="so in salesOrders.data"
                                :key="so.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ so.no_so }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">{{ so.customer?.nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Tipe: {{ so.customer?.tipe }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-800 dark:text-gray-200">
                                    {{ so.warehouse?.nama }}
                                </td>
                                <td class="px-6 py-4 font-mono text-sm text-gray-700 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(so.tanggal) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ formatCurrency(so.total) }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="so.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end">
                                        <Link
                                            :href="route('transactions.sales-orders.show', so.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="salesOrders.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
