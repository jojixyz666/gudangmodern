<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Eye, FileText, Calendar, User, Truck, Plus } from 'lucide-vue-next';

const props = defineProps({
    deliveryOrders: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');

watch(search, (value) => {
    router.get(route('transactions.delivery-orders.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
});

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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Surat Jalan (Delivery Order)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari DO (nomor, customer)..." />
                </div>
                <Link
                    :href="route('transactions.delivery-orders.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Terbitkan DO</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nomor DO (Surat Jalan)</th>
                                <th class="px-6 py-4">Customer</th>
                                <th class="px-6 py-4">Nomor PL Referensi</th>
                                <th class="px-6 py-4">Ekspedisi / Kurir</th>
                                <th class="px-6 py-4 font-mono">No. Resi / Paket</th>
                                <th class="px-6 py-4">Tanggal Kirim</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="deliveryOrders.data.length === 0">
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <FileText class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data Surat Jalan (DO)</span>
                                        <span class="text-xs">Silakan terbitkan surat jalan baru berdasarkan Picking List selesai.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="doObj in deliveryOrders.data"
                                :key="doObj.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ doObj.no_do }}
                                </td>
                                <td class="px-6 py-4 font-semibold text-gray-800 dark:text-gray-200">
                                    {{ doObj.customer?.nama }}
                                </td>
                                <td class="px-6 py-4 font-mono text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline">
                                    <Link :href="route('transactions.picking-lists.show', doObj.picking_list_id)">
                                        {{ doObj.picking_list?.no_pl }}
                                    </Link>
                                </td>
                                <td class="px-6 py-4 space-y-0.5">
                                    <div class="flex items-center text-xs text-gray-800 dark:text-gray-200 gap-1">
                                        <Truck class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ doObj.kurir || '—' }}</span>
                                    </div>
                                    <div v-if="doObj.nama_kendaraan" class="text-[10px] text-gray-400 font-mono">
                                        Armada: {{ doObj.nama_kendaraan }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-gray-700 dark:text-gray-300">
                                    {{ doObj.no_resi || '—' }}
                                </td>
                                <td class="px-6 py-4 font-mono text-sm text-gray-750 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(doObj.tanggal) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="doObj.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end">
                                        <Link
                                            :href="route('transactions.delivery-orders.show', doObj.id)"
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

                <Pagination :links="deliveryOrders.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
