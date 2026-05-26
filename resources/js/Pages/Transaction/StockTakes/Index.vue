<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Eye, ClipboardCheck, Calendar, User, Warehouse, Plus } from 'lucide-vue-next';

const props = defineProps({
    stockTakes: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');

watch(search, (value) => {
    router.get(route('transactions.stock-takes.index'), { search: value }, {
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Stok Opname (Stocktaking)</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari opname (nomor, nama gudang)..." />
                </div>
                <Link
                    :href="route('transactions.stock-takes.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Inisiasi Opname</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nomor Sesi</th>
                                <th class="px-6 py-4">Gudang Audit</th>
                                <th class="px-6 py-4">Metode</th>
                                <th class="px-6 py-4">Mulai Audit</th>
                                <th class="px-6 py-4">Selesai Audit</th>
                                <th class="px-6 py-4">PIC Inisiator</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="stockTakes.data.length === 0">
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <ClipboardCheck class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada sesi Stok Opname</span>
                                        <span class="text-xs">Silakan inisiasi sesi Stok Opname baru untuk audit gudang.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="st in stockTakes.data"
                                :key="st.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ st.no_opname }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-800 dark:text-gray-200">
                                    <div class="flex items-center gap-1.5">
                                        <Warehouse class="w-4 h-4 text-gray-400" />
                                        <span>{{ st.warehouse?.nama }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold"
                                        :class="st.metode === 'full' ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/20 dark:text-purple-400 border border-purple-200 dark:border-purple-800/30' : 'bg-orange-50 text-orange-700 dark:bg-orange-950/20 dark:text-orange-400 border border-orange-200 dark:border-orange-800/30'"
                                    >
                                        {{ st.metode === 'full' ? 'Full Opname' : 'Cycle Count' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-sm text-gray-850 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(st.tanggal_mulai) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-sm text-gray-850 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ formatDate(st.tanggal_selesai) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-gray-200">
                                        <User class="w-3.5 h-3.5 text-gray-400" />
                                        <span>{{ st.creator?.name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="st.status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end">
                                        <Link
                                            :href="route('transactions.stock-takes.show', st.id)"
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

                <Pagination :links="stockTakes.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
