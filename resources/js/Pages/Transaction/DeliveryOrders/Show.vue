<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, Calendar, User, FileText, Warehouse, Truck, Layers, Package } from 'lucide-vue-next';

const props = defineProps({
    deliveryOrder: { type: Object, required: true },
});

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const formatLabel = (loc) => {
    if (!loc) return '—';
    return [loc.zona, loc.rak, loc.kolom, loc.baris].filter(Boolean).join('-');
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.delivery-orders.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Surat Jalan (DO)</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Top Status Panel -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl font-bold text-gray-950 dark:text-white font-mono">{{ deliveryOrder.no_do }}</h1>
                        <StatusBadge :status="deliveryOrder.status" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Diterbitkan oleh: <span class="font-semibold">{{ deliveryOrder.creator?.name }}</span></p>
                </div>
            </div>

            <!-- Meta Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Customer info (Ship To) -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <User class="w-4 h-4 text-blue-500" />
                        <span>Tujuan Pengiriman</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ deliveryOrder.customer?.nama }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-0.5">Kode: {{ deliveryOrder.customer?.kode }}</div>
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-350 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <p class="font-semibold"><span class="text-gray-400">PIC:</span> {{ deliveryOrder.customer?.kontak_person || '—' }}</p>
                        <p class="truncate"><span class="text-gray-400">Telp:</span> {{ deliveryOrder.customer?.telepon || '—' }}</p>
                    </div>
                </div>

                <!-- Expedition & Shipping details -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Truck class="w-4 h-4 text-blue-500" />
                        <span>Logistik & Ekspedisi</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ deliveryOrder.kurir || '—' }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500 font-mono mt-0.5">No. Resi: {{ deliveryOrder.no_resi || '—' }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <span class="text-gray-400 font-semibold">Armada:</span>
                        <span>{{ deliveryOrder.nama_kendaraan || '—' }}</span>
                    </div>
                </div>

                <!-- Source Warehouse & Picking List -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Warehouse class="w-4 h-4 text-blue-500" />
                        <span>Asal Gudang & Jadwal</span>
                    </h2>
                    <div class="text-sm space-y-2 text-gray-650 dark:text-gray-300">
                        <div class="flex justify-between border-b border-gray-100 dark:border-gray-700 pb-1.5">
                            <span class="text-gray-400 font-semibold">Tgl. Kirim:</span>
                            <span class="font-bold font-mono">{{ formatDate(deliveryOrder.tanggal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-semibold">Ref PL:</span>
                            <Link
                                :href="route('transactions.picking-lists.show', deliveryOrder.picking_list_id)"
                                class="font-bold font-mono text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline"
                            >
                                {{ deliveryOrder.picking_list?.no_pl }}
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items list -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Dikirim</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4 text-center">Jumlah Dikirim</th>
                                <th class="px-6 py-4">Asal Lokasi Rak (Bin)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr
                                v-for="item in deliveryOrder.picking_list?.items"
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
                                <td class="px-6 py-4 text-center font-mono font-bold text-red-600 dark:text-red-400">
                                    -{{ item.qty_actual }} {{ item.unit?.singkatan }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-100 dark:border-blue-900">
                                        <Layers class="w-3.5 h-3.5" />
                                        <span>{{ formatLabel(item.location) }}</span>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-6 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-150 dark:border-gray-700">
                    <span class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Catatan Tambahan Surat Jalan</span>
                    <p class="text-gray-600 dark:text-gray-400 italic text-sm">
                        {{ deliveryOrder.catatan || 'Tidak ada catatan.' }}
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
