<script setup>
import { router, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, CheckCircle, Truck, ClipboardCheck, ArrowRight, Calendar, User, Warehouse, FileText } from 'lucide-vue-next';

const props = defineProps({
    transfer: { type: Object, required: true },
});

const page = usePage();
const userRole = page.props.auth.user?.role?.name || page.props.auth.user?.role || '';

const isManagerOrAdmin = ['super_admin', 'admin', 'manager'].includes(userRole);

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const handleApprove = () => {
    if (confirm('Apakah Anda yakin ingin menyetujui transfer stok ini?')) {
        router.post(route('transactions.transfers.approve', props.transfer.id));
    }
};

const handleShip = () => {
    if (confirm('Apakah Anda yakin barang sudah dikirim dan ingin memulai perjalanan transit? Stok di gudang asal akan dikurangi.')) {
        router.post(route('transactions.transfers.ship', props.transfer.id));
    }
};

const handleReceive = () => {
    if (confirm('Apakah Anda yakin barang sudah tiba dan ingin mengkonfirmasi penerimaan? Stok di gudang tujuan akan ditambahkan.')) {
        router.post(route('transactions.transfers.receive', props.transfer.id));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.transfers.index')"
                    class="p-1.5 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Transfer Stok</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Timeline / Progress -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <h4 class="text-sm font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-4">
                    Status Transit Alur Kerja
                </h4>
                <div class="flex flex-col md:flex-row items-center justify-between gap-4 md:gap-2">
                    <!-- Step 1: Draft -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="transfer.status === 'draft' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'">
                            <span v-if="transfer.status === 'draft'">1</span>
                            <span v-else>✓</span>
                        </div>
                        <div class="text-center md:text-left">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Draft</p>
                            <p class="text-xs text-gray-455">Dibuat oleh {{ transfer.creator?.name }}</p>
                        </div>
                    </div>

                    <ArrowRight class="hidden md:block w-5 h-5 text-gray-300 dark:text-gray-600" />

                    <!-- Step 2: Approved -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="transfer.status === 'disetujui' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : (['dalam_perjalanan', 'diterima'].includes(transfer.status) ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-400')">
                            <span v-if="['draft', 'disetujui'].includes(transfer.status)">2</span>
                            <span v-else>✓</span>
                        </div>
                        <div class="text-center md:text-left">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white" :class="!['disetujui', 'dalam_perjalanan', 'diterima'].includes(transfer.status) && 'text-gray-400'">
                                Disetujui
                            </p>
                            <p class="text-xs text-gray-455" v-if="transfer.approver">Oleh {{ transfer.approver?.name }}</p>
                            <p class="text-xs text-gray-400 italic" v-else>Menunggu Persetujuan</p>
                        </div>
                    </div>

                    <ArrowRight class="hidden md:block w-5 h-5 text-gray-300 dark:text-gray-600" />

                    <!-- Step 3: Shipped -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="transfer.status === 'dalam_perjalanan' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : (transfer.status === 'diterima' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-400')">
                            <span v-if="transfer.status !== 'diterima'">3</span>
                            <span v-else>✓</span>
                        </div>
                        <div class="text-center md:text-left">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white" :class="!['dalam_perjalanan', 'diterima'].includes(transfer.status) && 'text-gray-400'">
                                Dalam Perjalanan
                            </p>
                            <p class="text-xs text-gray-400" v-if="transfer.status === 'dalam_perjalanan'">Sedang Transit</p>
                            <p class="text-xs text-gray-400 italic" v-else-if="['draft', 'disetujui'].includes(transfer.status)">Belum Dikirim</p>
                            <p class="text-xs text-green-600 font-semibold" v-else>Sudah Dikirim</p>
                        </div>
                    </div>

                    <ArrowRight class="hidden md:block w-5 h-5 text-gray-300 dark:text-gray-600" />

                    <!-- Step 4: Received -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="transfer.status === 'diterima' ? 'bg-green-600 text-white shadow-lg shadow-green-500/20' : 'bg-gray-100 dark:bg-gray-700 text-gray-400'">
                            <span>4</span>
                        </div>
                        <div class="text-center md:text-left">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white" :class="transfer.status !== 'diterima' && 'text-gray-400'">
                                Diterima
                            </p>
                            <p class="text-xs text-green-600 dark:text-green-400 font-semibold" v-if="transfer.status === 'diterima'">Selesai</p>
                            <p class="text-xs text-gray-400 italic" v-else>Menunggu Kedatangan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transfer Details Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left Details -->
                <div class="md:col-span-2 bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-4">
                        <div>
                            <span class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">
                                Dokumen Transfer Stok
                            </span>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white font-mono mt-0.5">
                                {{ transfer.no_transfer }}
                            </h2>
                        </div>
                        <StatusBadge :status="transfer.status" />
                    </div>

                    <!-- Warehouse Source to Destination -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-gray-50/50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-100 dark:border-gray-700/50">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-gray-450 uppercase tracking-wider">Gudang Asal (Source)</p>
                            <div class="flex items-center gap-2 text-gray-850 dark:text-gray-200">
                                <Warehouse class="w-4 h-4 text-gray-400" />
                                <span class="font-semibold">{{ transfer.warehouse_from?.nama }}</span>
                            </div>
                            <p class="text-xs text-gray-455 ml-6">{{ transfer.warehouse_from?.alamat }}</p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-medium text-gray-450 uppercase tracking-wider">Gudang Tujuan (Destination)</p>
                            <div class="flex items-center gap-2 text-gray-850 dark:text-gray-200">
                                <Warehouse class="w-4 h-4 text-blue-500" />
                                <span class="font-semibold text-blue-600 dark:text-blue-400">{{ transfer.warehouse_to?.nama }}</span>
                            </div>
                            <p class="text-xs text-gray-455 ml-6">{{ transfer.warehouse_to?.alamat }}</p>
                        </div>
                    </div>

                    <!-- Items Grid -->
                    <div class="space-y-3">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                            Rincian Barang Yang Ditransfer
                        </h3>
                        <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl overflow-hidden">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                        <th class="px-4 py-3">Nama Barang</th>
                                        <th class="px-4 py-3 text-center">Rak Asal</th>
                                        <th class="px-4 py-3 text-center">Rak Tujuan</th>
                                        <th class="px-4 py-3 text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-150 dark:divide-gray-700">
                                    <tr v-for="item in transfer.items" :key="item.id" class="hover:bg-gray-50/30 dark:hover:bg-gray-700/10">
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900 dark:text-white">{{ item.item?.nama }}</div>
                                            <div class="text-xs text-gray-400 font-mono">{{ item.item?.kode }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
                                            {{ item.location_from ? `${item.location_from.zona}-${item.location_from.rak}-${item.location_from.kolom}-${item.location_from.baris}` : '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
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
                </div>

                <!-- Right Metadata & Actions -->
                <div class="space-y-6">
                    <!-- Metadata Info -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider border-b border-gray-150 dark:border-gray-700 pb-2">
                            Informasi Dokumen
                        </h3>
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-450 flex items-center gap-1.5">
                                    <Calendar class="w-4 h-4 text-gray-400" />
                                    Tanggal Kirim
                                </span>
                                <span class="font-mono text-gray-900 dark:text-white">
                                    {{ formatDate(transfer.tanggal) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-450 flex items-center gap-1.5">
                                    <User class="w-4 h-4 text-gray-400" />
                                    Dibuat Oleh
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white">
                                    {{ transfer.creator?.name }}
                                </span>
                            </div>
                            <div v-if="transfer.approver" class="flex items-center justify-between text-sm">
                                <span class="text-gray-450 flex items-center gap-1.5">
                                    <CheckCircle class="w-4 h-4 text-green-500" />
                                    Disetujui Oleh
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white">
                                    {{ transfer.approver?.name }}
                                </span>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div v-if="transfer.catatan" class="pt-3 border-t border-gray-150 dark:border-gray-700">
                            <span class="text-xs font-semibold text-gray-450 flex items-center gap-1 mb-1.5">
                                <FileText class="w-3.5 h-3.5 text-gray-400" />
                                Catatan
                            </span>
                            <p class="text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2.5 rounded-lg border border-gray-150 dark:border-gray-700">
                                {{ transfer.catatan }}
                            </p>
                        </div>
                    </div>

                    <!-- Action Panel -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
                        <h3 class="text-sm font-bold text-gray-850 dark:text-white uppercase tracking-wider mb-2">
                            Aksi Transaksi
                        </h3>

                        <!-- Action: Approve (Manager only in Draft) -->
                        <button
                            v-if="transfer.status === 'draft' && isManagerOrAdmin"
                            @click="handleApprove"
                            class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-150 gap-2"
                        >
                            <CheckCircle class="w-4 h-4" />
                            <span>Setujui Transfer</span>
                        </button>

                        <!-- Action: Ship (Disetujui -> Dalam Perjalanan) -->
                        <button
                            v-if="transfer.status === 'disetujui'"
                            @click="handleShip"
                            class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-150 gap-2"
                        >
                            <Truck class="w-4 h-4" />
                            <span>Kirim Barang (Transit)</span>
                        </button>

                        <!-- Action: Receive (Dalam Perjalanan -> Diterima) -->
                        <button
                            v-if="transfer.status === 'dalam_perjalanan'"
                            @click="handleReceive"
                            class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 rounded-xl shadow-md shadow-green-500/10 hover:shadow-lg transition-all duration-150 gap-2"
                        >
                            <ClipboardCheck class="w-4 h-4" />
                            <span>Konfirmasi Penerimaan</span>
                        </button>

                        <!-- Static Message when Diterima / Selesai -->
                        <div
                            v-if="transfer.status === 'diterima'"
                            class="p-3 bg-green-50 dark:bg-green-950/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800/30 rounded-xl text-xs font-semibold flex items-center gap-2"
                        >
                            <CheckCircle class="w-4.5 h-4.5 flex-shrink-0" />
                            <span>Transfer telah berhasil diselesaikan secara penuh. Stok di gudang tujuan telah bertambah.</span>
                        </div>

                        <div
                            v-if="transfer.status === 'draft' && !isManagerOrAdmin"
                            class="p-3 bg-yellow-50 dark:bg-yellow-950/20 text-yellow-750 dark:text-yellow-400 border border-yellow-250 dark:border-yellow-800/30 rounded-xl text-xs font-medium flex items-center gap-2"
                        >
                            <CheckCircle class="w-4.5 h-4.5 flex-shrink-0 text-yellow-500" />
                            <span>Transfer berstatus Draft. Menunggu supervisor/manajer menyetujui dokumen ini.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
