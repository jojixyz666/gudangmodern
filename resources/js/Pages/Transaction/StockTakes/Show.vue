<script setup>
import { ref, reactive, computed } from 'vue';
import { router, Link, usePage, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import {
    ArrowLeft, ClipboardCheck, Calendar, User, Warehouse,
    Play, Save, CheckCircle, Plus, Trash2, HelpCircle, FileText, AlertTriangle
} from 'lucide-vue-next';

const props = defineProps({
    stockTake: { type: Object, required: true },
    availableStocks: { type: Array, default: () => [] },
});

const page = usePage();
const userRole = page.props.auth.user?.role?.name || page.props.auth.user?.role || '';
const isManagerOrAdmin = ['super_admin', 'admin', 'manager'].includes(userRole);

// Local State for Cycle Count additions in Draft Mode
const cycleItems = ref([]);
const newCycleStockIdx = ref('');

const addCycleItem = () => {
    if (newCycleStockIdx.value === '') return;
    const stock = props.availableStocks[newCycleStockIdx.value];
    
    // Check if already added
    if (cycleItems.value.some(x => x.item_id === stock.item_id && x.location_id === stock.location_id)) {
        alert('Barang di lokasi rak ini sudah dimasukkan.');
        return;
    }

    cycleItems.value.push({
        item_id: stock.item_id,
        item_kode: stock.item.kode,
        item_nama: stock.item.nama,
        location_id: stock.location_id,
        location_label: stock.location ? `${stock.location.zona}-${stock.location.rak}-${stock.location.kolom}-${stock.location.baris}` : 'Tanpa Lokasi',
        qty_sistem: stock.qty,
        unit_label: stock.item.unit.singkatan,
    });

    newCycleStockIdx.value = '';
};

const removeCycleItem = (index) => {
    cycleItems.value.splice(index, 1);
};

// Start Counting Action
const handleStartCount = () => {
    if (props.stockTake.metode === 'cycle_count' && cycleItems.value.length === 0) {
        alert('Silakan masukkan minimal 1 barang untuk diaudit.');
        return;
    }

    if (confirm('Apakah Anda yakin ingin memulai penghitungan fisik untuk sesi ini?')) {
        router.post(route('transactions.stock-takes.start', props.stockTake.id), {
            items: props.stockTake.metode === 'cycle_count' ? cycleItems.value : []
        });
    }
};

// Form for entering physical counts (Berlangsung mode)
const countForm = useForm({
    items: props.stockTake.items.map(item => ({
        id: item.id,
        item_nama: item.item?.nama,
        item_kode: item.item?.kode,
        unit_label: item.item?.unit?.singkatan,
        location_label: item.location ? `${item.location.zona}-${item.location.rak}-${item.location.kolom}-${item.location.baris}` : '—',
        qty_sistem: item.qty_sistem,
        qty_fisik: item.qty_fisik || 0,
        catatan: item.catatan || '',
    }))
});

const calculateVariance = (qtyFisik, qtySistem) => {
    return (qtyFisik || 0) - qtySistem;
};

// Submit physical counts (Save Progress)
const handleSaveProgress = () => {
    countForm.post(route('transactions.stock-takes.submit', props.stockTake.id), {
        onSuccess: () => {
            // Handled by flash
        }
    });
};

// Approve adjustments and sync stocks (Manager only)
const handleApproveAdjustments = () => {
    if (confirm('PERINGATAN: Menyetujui adjustment akan langsung mengoreksi kuantitas stok sistem dan mencatat mutasi log. Apakah Anda yakin?')) {
        router.post(route('transactions.stock-takes.adjust', props.stockTake.id));
    }
};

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
                    :href="route('transactions.stock-takes.index')"
                    class="p-1.5 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Stok Opname</span>
            </div>
        </template>

        <div class="space-y-6 max-w-6xl mx-auto">
            <!-- Timeline Tracker -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <h4 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-4">
                    Status Sesi Alur Audit
                </h4>
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 sm:gap-2">
                    <!-- Step 1: Draft -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="stockTake.status === 'draft' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'">
                            <span v-if="stockTake.status === 'draft'">1</span>
                            <span v-else>✓</span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Inisiasi</p>
                            <p class="text-xs text-gray-400">Metode: {{ stockTake.metode === 'full' ? 'Full' : 'Cycle Count' }}</p>
                        </div>
                    </div>

                    <!-- Step 2: Counting -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="stockTake.status === 'berlangsung' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : (stockTake.status === 'selesai' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-400')">
                            <span v-if="['draft', 'berlangsung'].includes(stockTake.status)">2</span>
                            <span v-else>✓</span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white" :class="stockTake.status === 'draft' && 'text-gray-400'">
                                Penghitungan
                            </p>
                            <p class="text-xs text-gray-400" v-if="stockTake.status === 'berlangsung'">Input fisik aktif</p>
                            <p class="text-xs text-gray-400 italic" v-else>Fisik Belum Dihitung</p>
                        </div>
                    </div>

                    <!-- Step 3: Finished / Synced -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                             :class="stockTake.status === 'selesai' ? 'bg-green-600 text-white shadow-lg shadow-green-500/20' : 'bg-gray-100 dark:bg-gray-700 text-gray-400'">
                            <span>3</span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white" :class="stockTake.status !== 'selesai' && 'text-gray-400'">
                                Rekonsiliasi & Selesai
                            </p>
                            <p class="text-xs text-green-600 dark:text-green-400 font-semibold" v-if="stockTake.status === 'selesai'">Stok Sinkron</p>
                            <p class="text-xs text-gray-400 italic" v-else>Menunggu Approval</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Header Grid Info -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Document Info Card -->
                <div class="md:col-span-2 bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-3">
                        <div>
                            <span class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider block">
                                Sesi Stok Opname Gudang
                            </span>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white font-mono mt-0.5">
                                {{ stockTake.no_opname }}
                            </h2>
                        </div>
                        <StatusBadge :status="stockTake.status" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm pt-2">
                        <div class="space-y-1">
                            <span class="text-gray-450 block">Gudang Audit</span>
                            <span class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <Warehouse class="w-4 h-4 text-gray-400" />
                                {{ stockTake.warehouse?.nama }}
                            </span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-gray-450 block">Mulai Audit</span>
                            <span class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <Calendar class="w-4 h-4 text-gray-400" />
                                {{ formatDate(stockTake.tanggal_mulai) }}
                            </span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-gray-450 block">PIC Inisiator</span>
                            <span class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <User class="w-4 h-4 text-gray-400" />
                                {{ stockTake.creator?.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Side Panel Context Action -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col justify-center space-y-4">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                        Aksi Audit Sesi
                    </h3>

                    <!-- Status Action Draft: Mulai Penghitungan -->
                    <button
                        v-if="stockTake.status === 'draft'"
                        @click="handleStartCount"
                        class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-150 gap-2"
                    >
                        <Play class="w-4 h-4" />
                        <span>Mulai Hitung Fisik</span>
                    </button>

                    <!-- Status Action Berlangsung: Save Progress (Staff) -->
                    <button
                        v-if="stockTake.status === 'berlangsung'"
                        @click="handleSaveProgress"
                        :disabled="countForm.processing"
                        class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 border border-blue-200 dark:border-blue-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-xl transition-all duration-150 gap-2"
                    >
                        <Save class="w-4 h-4" />
                        <span>Simpan Progress Hitung</span>
                    </button>

                    <!-- Status Action Berlangsung: Approve Adjustments (Manager) -->
                    <button
                        v-if="stockTake.status === 'berlangsung' && isManagerOrAdmin"
                        @click="handleApproveAdjustments"
                        class="w-full inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 rounded-xl shadow-md shadow-green-500/10 hover:shadow-lg transition-all duration-150 gap-2 animate-pulse"
                    >
                        <CheckCircle class="w-4 h-4" />
                        <span>Approve & Sinkronisasi Stok</span>
                    </button>

                    <!-- Status Completed Stamp -->
                    <div
                        v-if="stockTake.status === 'selesai'"
                        class="p-3 bg-green-50 dark:bg-green-950/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800/30 rounded-xl text-xs font-semibold flex items-center gap-2"
                    >
                        <CheckCircle class="w-5 h-5 flex-shrink-0" />
                        <span>Sesi Stok Opname ini telah diselesaikan secara penuh dan stok fisik sistem telah berhasil direkonsiliasikan.</span>
                    </div>
                </div>
            </div>

            <!-- Interactive Audit Sheet Grid -->
            <!-- 1. DRAFT MODE - CYCLE COUNT SELECTOR -->
            <div v-if="stockTake.status === 'draft' && stockTake.metode === 'cycle_count'" class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                    Pilih Barang yang Diaudit (Cycle Count)
                </h3>
                
                <div class="flex flex-col sm:flex-row gap-3 items-end p-4 rounded-xl border border-gray-150 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/20">
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">
                            Barang Aktif di Gudang
                        </label>
                        <select
                            v-model="newCycleStockIdx"
                            class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm"
                        >
                            <option value="" disabled>Pilih Barang & Rak Lokasi</option>
                            <option
                                v-for="(stock, idx) in availableStocks"
                                :key="stock.id"
                                :value="idx"
                            >
                                {{ stock.item.kode }} - {{ stock.item.nama }} (Rak: {{ stock.location ? `${stock.location.zona}-${stock.location.rak}-${stock.location.kolom}-${stock.location.baris}` : '—' }}, Stok: {{ stock.qty }} {{ stock.item.unit.singkatan }})
                            </option>
                        </select>
                    </div>
                    <button
                        type="button"
                        @click="addCycleItem"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold inline-flex items-center gap-1.5"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Tambahkan</span>
                    </button>
                </div>

                <!-- Listed items -->
                <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3 text-center">Rak Lokasi</th>
                                <th class="px-4 py-3 text-right">Stok Sistem</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-700">
                            <tr v-if="cycleItems.length === 0">
                                <td colspan="4" class="px-4 py-8 text-center text-gray-400 text-xs">
                                    Belum ada barang dimasukkan. Silakan pilih barang di atas.
                                </td>
                            </tr>
                            <tr v-for="(item, idx) in cycleItems" :key="idx">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ item.item_nama }}</div>
                                    <div class="text-xs text-gray-400 font-mono">{{ item.item_kode }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
                                    {{ item.location_label }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-gray-900 dark:text-white">
                                    {{ item.qty_sistem }} {{ item.unit_label }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        @click="removeCycleItem(idx)"
                                        class="p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. DRAFT MODE - FULL OPNAME STATIC GRID -->
            <div v-if="stockTake.status === 'draft' && stockTake.metode === 'full'" class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                    Daftar Barang Audit (Full Audit Sheet)
                </h3>
                <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3 text-center">Rak Lokasi</th>
                                <th class="px-4 py-3 text-right">Stok Sistem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-700">
                            <tr v-for="item in stockTake.items" :key="item.id">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ item.item?.nama }}</div>
                                    <div class="text-xs text-gray-400 font-mono">{{ item.item?.kode }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
                                    {{ item.location ? `${item.location.zona}-${item.location.rak}-${item.location.kolom}-${item.location.baris}` : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-gray-900 dark:text-white">
                                    {{ item.qty_sistem }} {{ item.item?.unit?.singkatan }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. BERLANGSUNG MODE - FORM COUNT SHEET -->
            <div v-if="stockTake.status === 'berlangsung'" class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-3">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                        Lembar Penghitungan Fisik
                    </h3>
                    <span class="text-xs font-semibold text-yellow-600 dark:text-yellow-400 flex items-center gap-1">
                        <AlertTriangle class="w-3.5 h-3.5" />
                        <span>Ketik jumlah fisik yang dihitung di lapangan. Selisih akan terhitung secara real-time.</span>
                    </span>
                </div>

                <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3 text-center">Rak Lokasi</th>
                                <th class="px-4 py-3 text-right">Qty Sistem</th>
                                <th class="px-4 py-3 text-center w-36">Qty Fisik</th>
                                <th class="px-4 py-3 text-center w-24">Selisih</th>
                                <th class="px-4 py-3">Catatan / Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-700 bg-white dark:bg-gray-800">
                            <tr v-for="(item, index) in countForm.items" :key="item.id">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ item.item_nama }}</div>
                                    <div class="text-xs text-gray-450 font-mono">{{ item.item_kode }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
                                    {{ item.location_label }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-gray-650 dark:text-gray-300">
                                    {{ item.qty_sistem }} {{ item.unit_label }}
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            v-model.number="item.qty_fisik"
                                            min="0"
                                            class="w-full text-center px-2 py-1 border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg text-sm font-bold font-mono focus:ring-1 focus:ring-blue-500"
                                        />
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold">
                                    <span
                                        v-if="calculateVariance(item.qty_fisik, item.qty_sistem) > 0"
                                        class="text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-950/20 px-1.5 py-0.5 rounded-md border border-green-200 dark:border-green-800/30"
                                    >
                                        +{{ calculateVariance(item.qty_fisik, item.qty_sistem) }}
                                    </span>
                                    <span
                                        v-else-if="calculateVariance(item.qty_fisik, item.qty_sistem) < 0"
                                        class="text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/20 px-1.5 py-0.5 rounded-md border border-red-200 dark:border-red-800/30"
                                    >
                                        {{ calculateVariance(item.qty_fisik, item.qty_sistem) }}
                                    </span>
                                    <span v-else class="text-gray-500">0</span>
                                </td>
                                <td class="px-4 py-2">
                                    <input
                                        type="text"
                                        v-model="item.catatan"
                                        placeholder="Catat selisih jika ada..."
                                        class="w-full px-2.5 py-1 border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-xs rounded-lg"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. SELESAI MODE - VARIANCE REPORT & COMPLETED SHEET -->
            <div v-if="stockTake.status === 'selesai'" class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                    Laporan Hasil Rekonsiliasi Opname
                </h3>
                <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3 text-center">Rak Lokasi</th>
                                <th class="px-4 py-3 text-right">Qty Sistem</th>
                                <th class="px-4 py-3 text-right">Qty Fisik</th>
                                <th class="px-4 py-3 text-center">Selisih (Variance)</th>
                                <th class="px-4 py-3">Catatan Audit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-700">
                            <tr v-for="item in stockTake.items" :key="item.id" class="hover:bg-gray-50/30 dark:hover:bg-gray-700/10">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ item.item?.nama }}</div>
                                    <div class="text-xs text-gray-400 font-mono">{{ item.item?.kode }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono text-xs text-gray-800 dark:text-gray-200">
                                    {{ item.location ? `${item.location.zona}-${item.location.rak}-${item.location.kolom}-${item.location.baris}` : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-gray-650 dark:text-gray-300">
                                    {{ item.qty_sistem }} {{ item.item?.unit?.singkatan }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-gray-850 dark:text-gray-200">
                                    {{ item.qty_fisik }} {{ item.item?.unit?.singkatan }}
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-bold">
                                    <span
                                        v-if="item.qty_selisih > 0"
                                        class="text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-950/20 px-2 py-0.5 rounded-md border border-green-200 dark:border-green-800/30"
                                    >
                                        +{{ item.qty_selisih }}
                                    </span>
                                    <span
                                        v-else-if="item.qty_selisih < 0"
                                        class="text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/20 px-2 py-0.5 rounded-md border border-red-200 dark:border-red-800/30"
                                    >
                                        {{ item.qty_selisih }}
                                    </span>
                                    <span v-else class="text-gray-500">0</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-450 italic">
                                    {{ item.catatan || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Adjustment Record audit logs -->
                <div v-if="stockTake.adjustments.length > 0" class="pt-4 border-t border-gray-150 dark:border-gray-700 space-y-3">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                        <FileText class="w-4.5 h-4.5 text-blue-600" />
                        <span>Koreksi Penyesuaian Stok Terposting</span>
                    </h3>
                    <div class="overflow-x-auto border border-gray-150 dark:border-gray-700 rounded-xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-150 dark:border-gray-700">
                                    <th class="px-4 py-2.5">Barang</th>
                                    <th class="px-4 py-2.5 text-center">Koreksi Qty</th>
                                    <th class="px-4 py-2.5">Alasan Penyesuaian</th>
                                    <th class="px-4 py-2.5">Disetujui Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-150 dark:divide-gray-700 bg-white dark:bg-gray-850">
                                <tr v-for="adj in stockTake.adjustments" :key="adj.id">
                                    <td class="px-4 py-2.5">
                                        <span class="font-bold text-gray-800 dark:text-white">{{ adj.item?.nama }}</span>
                                        <span class="font-mono text-gray-450 ml-1.5">({{ adj.item?.kode }})</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-mono font-bold">
                                        <span v-if="adj.adjustment_qty > 0" class="text-green-600 dark:text-green-400">+{{ adj.adjustment_qty }}</span>
                                        <span v-else class="text-red-600 dark:text-red-400">{{ adj.adjustment_qty }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">
                                        {{ adj.reason }}
                                    </td>
                                    <td class="px-4 py-2.5 text-gray-800 dark:text-gray-200">
                                        {{ adj.approver?.name || '—' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
