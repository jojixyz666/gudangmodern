<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, CheckCircle2, ClipboardCopy, Calendar, User, Users, Warehouse, MapPin, Package } from 'lucide-vue-next';

const props = defineProps({
    salesOrder: { type: Object, required: true },
});

const page = usePage();
const currentUser = computed(() => page.props.auth.user);

const canApprove = computed(() => {
    const roles = currentUser.value?.roles || [];
    return roles.includes('super_admin') || roles.includes('manager') || roles.includes('admin');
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

const approveSo = () => {
    if (confirm('Apakah Anda yakin ingin menyetujui Sales Order ini?')) {
        router.post(route('transactions.sales-orders.approve', props.salesOrder.id));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.sales-orders.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Sales Order</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Top Status Banner -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl font-bold text-gray-950 dark:text-white font-mono">{{ salesOrder.no_so }}</h1>
                        <StatusBadge :status="salesOrder.status" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dibuat oleh: <span class="font-semibold">{{ salesOrder.creator?.name }}</span></p>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Approve Action -->
                    <button
                        v-if="salesOrder.status === 'draft' && canApprove"
                        @click="approveSo"
                        class="px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-md shadow-emerald-500/10 hover:shadow-lg transition-all duration-150 flex items-center gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        <span>Setujui (Approve)</span>
                    </button>

                    <!-- Generate Picking List Shortcut -->
                    <Link
                        v-if="salesOrder.status === 'disetujui'"
                        :href="route('transactions.picking-lists.create', { sales_order_id: salesOrder.id })"
                        class="px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-150 flex items-center gap-2"
                    >
                        <ClipboardCopy class="w-4 h-4" />
                        <span>Buat Picking List</span>
                    </Link>
                </div>
            </div>

            <!-- Customer & Warehouse Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Customer Details -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Users class="w-4 h-4 text-blue-500" />
                        <span>Informasi Pelanggan</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ salesOrder.customer?.nama }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500 font-mono mt-0.5">Kode: {{ salesOrder.customer?.kode }}</div>
                    </div>
                    <div class="text-sm space-y-1 text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <p class="font-medium"><span class="text-gray-400 font-semibold">Tipe Outlet:</span> <StatusBadge :status="salesOrder.customer?.tipe" /></p>
                        <p><span class="text-gray-400 font-semibold">PIC:</span> {{ salesOrder.customer?.kontak_person || '—' }}</p>
                        <p><span class="text-gray-400 font-semibold">Telp:</span> {{ salesOrder.customer?.telepon || '—' }}</p>
                    </div>
                </div>

                <!-- Warehouse Origin Details -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Warehouse class="w-4 h-4 text-blue-500" />
                        <span>Gudang Pengirim</span>
                    </h2>
                    <div>
                        <div class="font-bold text-lg text-gray-950 dark:text-white">{{ salesOrder.warehouse?.nama }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500 font-mono mt-0.5">Kode: {{ salesOrder.warehouse?.kode }}</div>
                    </div>
                    <div class="text-sm text-gray-650 dark:text-gray-300 border-t border-gray-100 dark:border-gray-700 pt-3 flex items-start gap-1">
                        <span class="text-gray-400 font-semibold">PIC Gudang:</span>
                        <span>{{ salesOrder.warehouse?.pic || '—' }}</span>
                    </div>
                </div>

                <!-- Dates & Address -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-blue-500" />
                        <span>Detail Pengiriman</span>
                    </h2>
                    <div class="text-sm space-y-2 text-gray-650 dark:text-gray-300">
                        <div class="flex justify-between border-b border-gray-100 dark:border-gray-700 pb-1.5">
                            <span class="text-gray-400 font-semibold">Tanggal SO:</span>
                            <span class="font-bold font-mono">{{ formatDate(salesOrder.tanggal) }}</span>
                        </div>
                        <div class="flex flex-col pt-1">
                            <span class="text-gray-400 font-semibold text-xs uppercase mb-1">Alamat Kirim:</span>
                            <span class="font-medium text-xs bg-gray-50 dark:bg-gray-700/30 p-2 rounded-lg leading-relaxed border border-gray-100 dark:border-gray-750 block truncate max-w-full" :title="salesOrder.alamat_pengiriman">{{ salesOrder.alamat_pengiriman || '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Dipesan</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4 text-center">Jumlah Dipesan</th>
                                <th class="px-6 py-4 text-center">Jumlah Dikirim</th>
                                <th class="px-6 py-4 text-right">Harga Jual</th>
                                <th class="px-6 py-4 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr
                                v-for="item in salesOrder.items"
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
                                <td class="px-6 py-4 text-center font-mono font-semibold text-gray-800 dark:text-gray-200">
                                    {{ item.qty_order }} {{ item.unit?.singkatan }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded font-mono font-bold text-xs"
                                        :class="{
                                            'bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800': item.qty_sent >= item.qty_order,
                                            'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800': item.qty_sent > 0 && item.qty_sent < item.qty_order,
                                            'bg-gray-100 text-gray-500 border border-gray-200 dark:bg-gray-700 dark:text-gray-400 dark:border-gray-600': item.qty_sent === 0,
                                        }"
                                    >
                                        {{ item.qty_sent }} {{ item.unit?.singkatan }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-gray-700 dark:text-gray-300">
                                    {{ formatCurrency(item.harga_jual) }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold text-gray-900 dark:text-white">
                                    {{ formatCurrency(item.qty_order * item.harga_jual) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Summary panel -->
                <div class="p-6 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-150 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="text-sm max-w-md">
                        <span class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Catatan Internal</span>
                        <p class="text-gray-600 dark:text-gray-400 italic text-sm">
                            {{ salesOrder.catatan || 'Tidak ada catatan.' }}
                        </p>
                    </div>

                    <div class="text-right space-y-1">
                        <span class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Total Nilai Penjualan</span>
                        <div class="text-2xl font-black text-blue-600 dark:text-blue-400 font-mono">{{ formatCurrency(salesOrder.total) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
