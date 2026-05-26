<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Eye, CornerUpRight, Calendar, User, Users, Plus } from 'lucide-vue-next';

const props = defineProps({
    customerReturns: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');

watch(search, (value) => {
    router.get(route('transactions.customer-returns.index'), { search: value }, {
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Retur Pelanggan (Customer Return)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari retur (nomor, customer)..." />
                </div>
                <Link
                    :href="route('transactions.customer-returns.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Buat Retur Pelanggan</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nomor Retur</th>
                                <th class="px-6 py-4">Customer</th>
                                <th class="px-6 py-4">Referensi DO (Surat Jalan)</th>
                                <th class="px-6 py-4">Tanggal Retur</th>
                                <th class="px-6 py-4">Alasan Retur</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="customerReturns.data.length === 0">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <CornerUpRight class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data Retur Pelanggan</span>
                                        <span class="text-xs">Silakan catat pengembalian barang rusak atau tidak cocok dari customer.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="ret in customerReturns.data"
                                :key="ret.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ ret.no_retur }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">{{ ret.customer?.nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">PIC: {{ ret.customer?.kontak_person || '—' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <Link
                                        v-if="ret.delivery_order"
                                        :href="route('transactions.delivery-orders.show', ret.delivery_order_id)"
                                        class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline"
                                    >
                                        {{ ret.delivery_order?.no_do }}
                                    </Link>
                                    <span v-else class="text-xs text-gray-400 italic">Langsung (Tanpa DO)</span>
                                </td>
                                <td class="px-6 py-4 font-mono text-sm text-gray-750 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(ret.tanggal) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 max-w-xs truncate text-sm text-gray-600 dark:text-gray-400">
                                    {{ ret.alasan || '—' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="ret.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end">
                                        <Link
                                            :href="route('transactions.customer-returns.show', ret.id)"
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

                <Pagination :links="customerReturns.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
