<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, Calendar, User, FileCheck, Warehouse, CornerUpRight, Package } from 'lucide-vue-next';

const props = defineProps({
    customerReturn: { type: Object, required: true },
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
                <Link
                    :href="route('transactions.customer-returns.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Retur Pelanggan</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Top Status Panel -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl font-bold text-gray-950 dark:text-white font-mono">{{ customerReturn.no_retur }}</h1>
                        <StatusBadge :status="customerReturn.status" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dicatat oleh: <span class="font-semibold">{{ customerReturn.creator?.name }}</span></p>
                </div>
            </div>

            <!-- Meta Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Related DO Info -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <FileCheck class="w-4 h-4 text-blue-500" />
                        <span>Referensi DO Asal</span>
                    </h2>
                    <div>
                        <Link
                            v-if="customerReturn.delivery_order"
                            :href="route('transactions.delivery-orders.show', customerReturn.delivery_order_id)"
                            class="font-bold text-lg text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline font-mono"
                        >
                            {{ customerReturn.delivery_order?.no_do }}
                        </Link>
                        <span class="font-bold text-lg text-gray-400 italic" v-else>Langsung (Tanpa DO)</span>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <p class="font-medium"><span class="text-gray-400 font-semibold">Tanggal Kirim:</span> {{ formatDate(customerReturn.delivery_order?.tanggal) }}</p>
                    </div>
                </div>

                <!-- Customer info -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <User class="w-4 h-4 text-blue-500" />
                        <span>Pelanggan</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ customerReturn.customer?.nama }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-0.5">Kode: {{ customerReturn.customer?.kode }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3 flex items-start gap-1">
                        <span class="text-gray-400 font-semibold">Kontak PIC:</span>
                        <span>{{ customerReturn.customer?.kontak_person || '—' }}</span>
                    </div>
                </div>

                <!-- Date Returned -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-blue-500" />
                        <span>Tanggal Retur</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white font-mono">{{ formatDate(customerReturn.tanggal) }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <span class="text-gray-400 font-semibold">Tipe Transaksi:</span>
                        <span class="font-semibold">Stock Re-entry / Quarantine</span>
                    </div>
                </div>
            </div>

            <!-- Items list -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Diretur</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4 text-center">Jumlah Diretur</th>
                                <th class="px-6 py-4 text-center">Kondisi Barang</th>
                                <th class="px-6 py-4">Catatan / Alasan Khusus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr
                                v-for="item in customerReturn.items"
                                :key="item.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-shrink-0 w-8 h-8 rounded bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400 border border-gray-200 dark:border-gray-650">
                                            <Package class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 dark:text-white">{{ item.item?.nama }}</div>
                                            <div class="font-mono text-xs text-gray-400 dark:text-gray-500">{{ item.item?.kode }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center font-mono font-bold text-blue-600 dark:text-blue-450">
                                    {{ item.qty }} {{ item.unit?.singkatan }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="item.kondisi" />
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ item.catatan || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-6 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-150 dark:border-gray-700">
                    <span class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Alasan Utama Retur</span>
                    <p class="text-gray-600 dark:text-gray-400 italic text-sm font-medium">
                        {{ customerReturn.alasan || 'Tidak ada catatan.' }}
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
