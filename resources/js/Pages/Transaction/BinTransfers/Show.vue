<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, CheckCircle, Calendar, User, Warehouse, FileText } from 'lucide-vue-next';

const props = defineProps({
    transfer: { type: Object, required: true },
});

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.bin-transfers.index')"
                    class="p-1.5 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Bin Transfer</span>
            </div>
        </template>

        <div class="space-y-6 max-w-4xl mx-auto">
            <!-- Main Card -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                <!-- Document Header -->
                <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-4">
                    <div>
                        <span class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">
                            Bin Transfer (Pemindahan Rak)
                        </span>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white font-mono mt-0.5">
                            {{ transfer.no_transfer }}
                        </h2>
                    </div>
                    <StatusBadge :status="transfer.status" />
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 bg-gray-50/50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-100 dark:border-gray-700/50">
                    <div class="space-y-1">
                        <span class="text-xs font-semibold text-gray-450 uppercase tracking-wider block">Gudang</span>
                        <div class="flex items-center gap-1.5 text-sm text-gray-850 dark:text-gray-200 font-semibold">
                            <Warehouse class="w-4 h-4 text-gray-450" />
                            <span>{{ transfer.warehouse_from?.nama }}</span>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <span class="text-xs font-semibold text-gray-450 uppercase tracking-wider block">Tanggal</span>
                        <div class="flex items-center gap-1.5 text-sm text-gray-850 dark:text-gray-200 font-semibold">
                            <Calendar class="w-4 h-4 text-gray-450" />
                            <span>{{ formatDate(transfer.tanggal) }}</span>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <span class="text-xs font-semibold text-gray-450 uppercase tracking-wider block">Operator</span>
                        <div class="flex items-center gap-1.5 text-sm text-gray-850 dark:text-gray-200 font-semibold">
                            <User class="w-4 h-4 text-gray-450" />
                            <span>{{ transfer.creator?.name }}</span>
                        </div>
                    </div>
                </div>

                <!-- Items Relocation Grid -->
                <div class="space-y-3">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                        Rincian Perpindahan Rak
                    </h3>
                    <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl overflow-hidden">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                    <th class="px-4 py-3">Nama Barang</th>
                                    <th class="px-4 py-3 text-center">Rak Asal (Source)</th>
                                    <th class="px-4 py-3 text-center">Rak Tujuan (Target)</th>
                                    <th class="px-4 py-3 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-150 dark:divide-gray-700">
                                <tr v-for="item in transfer.items" :key="item.id" class="hover:bg-gray-50/30 dark:hover:bg-gray-700/10">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ item.item?.nama }}</div>
                                        <div class="text-xs text-gray-400 font-mono">{{ item.item?.kode }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono text-xs text-red-600 dark:text-red-400 font-bold">
                                        {{ item.location_from ? `${item.location_from.zona}-${item.location_from.rak}-${item.location_from.kolom}-${item.location_from.baris}` : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono text-xs text-green-600 dark:text-green-400 font-bold">
                                        {{ item.location_to ? `${item.location_to.zona}-${item.location_to.rak}-${item.location_to.kolom}-${item.location_to.baris}` : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-gray-900 dark:text-white">
                                        {{ item.qty }} {{ item.item?.unit?.singkatan }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Notes / Catatan -->
                <div v-if="transfer.catatan" class="pt-2">
                    <span class="text-xs font-semibold text-gray-450 flex items-center gap-1 mb-1.5">
                        <FileText class="w-3.5 h-3.5 text-gray-400" />
                        Catatan Pemindahan
                    </span>
                    <p class="text-sm text-gray-650 dark:text-gray-300 bg-gray-50 dark:bg-gray-700/30 p-3 rounded-lg border border-gray-150 dark:border-gray-700/50">
                        {{ transfer.catatan }}
                    </p>
                </div>

                <!-- Footer execution success message -->
                <div class="flex items-center gap-2.5 p-4 bg-green-50 dark:bg-green-950/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800/30 rounded-xl text-xs font-semibold">
                    <CheckCircle class="w-5 h-5 flex-shrink-0" />
                    <span>Pemindahan barang antar rak telah sukses dieksekusi secara instan. Perubahan stok dan mutasi log kartu stok tercatat secara permanen di database.</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
