<script setup>
import { ref } from 'vue';
import { useForm, router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, Save, Calendar, User, FileCheck, Warehouse, ClipboardCheck, Layers } from 'lucide-vue-next';

const props = defineProps({
    pickingList: { type: Object, required: true },
});

const form = useForm({
    items: props.pickingList.items.map(item => ({
        id: item.id,
        qty_pick: item.qty_pick,
        qty_actual: item.qty_actual || item.qty_pick, // default actual to pick qty for speed
        nama: item.item?.nama,
        kode: item.item?.kode,
        singkatan: item.unit?.singkatan,
        location_label: [item.location?.zona, item.location?.rak, item.location?.kolom, item.location?.baris].filter(Boolean).join('-'),
    })),
});

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const submitConfirm = () => {
    form.post(route('transactions.picking-lists.confirm', props.pickingList.id));
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.picking-lists.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Picking List</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Top Status Panel -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl font-bold text-gray-950 dark:text-white font-mono">{{ pickingList.no_pl }}</h1>
                        <StatusBadge :status="pickingList.status" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dibuat oleh: <span class="font-semibold">{{ pickingList.creator?.name }}</span></p>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Confirm Picking Action (Draft only) -->
                    <button
                        v-if="pickingList.status === 'draft'"
                        @click="submitConfirm"
                        class="px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-md transition-all flex items-center gap-2"
                    >
                        <Save class="w-4 h-4" />
                        <span>Konfirmasi Hasil Picking</span>
                    </button>

                    <!-- Create Delivery Order Shortcut -->
                    <Link
                        v-if="pickingList.status === 'selesai' && !pickingList.delivery_order"
                        :href="route('transactions.delivery-orders.create', { picking_list_id: pickingList.id })"
                        class="px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md transition-all flex items-center gap-2"
                    >
                        <ClipboardCheck class="w-4 h-4" />
                        <span>Terbitkan Surat Jalan (DO)</span>
                    </Link>
                </div>
            </div>

            <!-- Meta Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Related SO Info -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <FileCheck class="w-4 h-4 text-blue-500" />
                        <span>Nomor Referensi SO</span>
                    </h2>
                    <div>
                        <Link
                            :href="route('transactions.sales-orders.show', pickingList.sales_order_id)"
                            class="font-bold text-lg text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline font-mono"
                        >
                            {{ pickingList.sales_order?.no_so }}
                        </Link>
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <p class="font-medium"><span class="text-gray-400">Customer:</span> {{ pickingList.sales_order?.customer?.nama }}</p>
                    </div>
                </div>

                <!-- Warehouse Source -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Warehouse class="w-4 h-4 text-blue-500" />
                        <span>Gudang Asal</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ pickingList.sales_order?.warehouse?.nama }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500 font-mono mt-0.5">PIC Gudang: {{ pickingList.sales_order?.warehouse?.pic || '—' }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <span class="text-gray-400">Alamat Gudang:</span>
                        <span class="truncate block max-w-full">{{ pickingList.sales_order?.warehouse?.alamat || '—' }}</span>
                    </div>
                </div>

                <!-- Date -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-blue-500" />
                        <span>Tanggal Pengambilan</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white font-mono">{{ formatDate(pickingList.tanggal) }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <span class="text-gray-400">Tipe Alokasi:</span>
                        <span class="font-semibold">Oldest Inventory (FIFO)</span>
                    </div>
                </div>
            </div>

            <!-- Items checklist table -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Daftar Pengambilan Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Staff gudang harus mengambil barang sesuai letak rak dan kuantitas di bawah ini.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Letak Rak Penyimpanan (Bin)</th>
                                <th class="px-6 py-4 text-center">Jumlah Harus Diambil</th>
                                <th class="px-6 py-4 text-center">Jumlah Aktual Diambil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr
                                v-for="(row, index) in form.items"
                                :key="row.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-950 dark:text-white">{{ row.nama }}</div>
                                    <div class="font-mono text-xs text-gray-400 dark:text-gray-500">{{ row.kode }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-100 dark:border-blue-900">
                                        <Layers class="w-3.5 h-3.5" />
                                        <span>{{ row.location_label }}</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center font-mono font-semibold text-gray-800 dark:text-gray-200">
                                    {{ row.qty_pick }} {{ row.singkatan }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div v-if="pickingList.status === 'draft'" class="flex items-center justify-center gap-1.5 max-w-[120px] mx-auto">
                                        <input
                                            type="number"
                                            v-model="row.qty_actual"
                                            min="0"
                                            :max="row.qty_pick"
                                            class="block w-full px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-950 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                            required
                                        />
                                        <span class="text-xs text-gray-450 font-medium">{{ row.singkatan }}</span>
                                    </div>
                                    <span v-else class="font-mono font-bold text-gray-800 dark:text-gray-200">
                                        {{ pickingList.items[index]?.qty_actual }} {{ row.singkatan }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
