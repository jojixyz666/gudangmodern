<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, ClipboardCopy, Layers, AlertCircle, ShoppingBag } from 'lucide-vue-next';

const props = defineProps({
    approvedSos: { type: Array, required: true },
    selectedSo: { type: Object, default: null },
    items: { type: Array, default: () => [] },
    soId: { type: [String, Number], default: '' },
});

const selectedSoId = ref(props.soId || '');

const form = useForm({
    sales_order_id: props.soId || '',
    tanggal: new Date().toISOString().split('T')[0],
    items: [],
});

const loadSoDetails = () => {
    if (selectedSoId.value) {
        router.get(route('transactions.picking-lists.create'), {
            sales_order_id: selectedSoId.value,
        }, {
            preserveState: true,
            only: ['selectedSo', 'items', 'soId'],
            onSuccess: () => {
                form.sales_order_id = selectedSoId.value;
                initializeItems();
            }
        });
    } else {
        router.get(route('transactions.picking-lists.create'));
    }
};

const initializeItems = () => {
    if (props.items.length > 0) {
        form.items = props.items.map(item => {
            return {
                sales_order_item_id: item.sales_order_item_id,
                item_id: item.item_id,
                nama: item.nama,
                kode: item.kode,
                singkatan: item.singkatan,
                unit_id: item.unit_id,
                location_id: item.location_id,
                location_label: item.location_label,
                qty_available: item.qty_available,
                qty_pick: item.qty_pick,
            };
        });
    } else {
        form.items = [];
    }
};

onMounted(() => {
    initializeItems();
});

watch(() => props.items, () => {
    initializeItems();
});

const submit = () => {
    // Check if any items have a null location (which represents insufficient stock allocation)
    const hasUnallocated = form.items.some(i => i.location_id === null || i.location_id === '');
    if (hasUnallocated) {
        if (!confirm('Peringatan: Terdapat barang dengan stok tidak mencukupi untuk dialokasikan ke lokasi rak. Apakah Anda yakin ingin memproses picking list dengan barang menggantung?')) {
            return;
        }
    }
    form.post(route('transactions.picking-lists.store'));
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Buat Picking List Baru</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- SO Selector & general information -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Select SO Reference -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <ClipboardCopy class="w-5 h-5 text-blue-500" />
                            <span>Referensi SO</span>
                        </div>

                        <!-- SO Selection -->
                        <div>
                            <label for="so_select" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Pilih Sales Order <span class="text-red-500">*</span></label>
                            <select
                                id="so_select"
                                v-model="selectedSoId"
                                @change="loadSoDetails"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Pilih SO Aktif —</option>
                                <option v-for="so in approvedSos" :key="so.id" :value="so.id">
                                    {{ so.no_so }} ({{ so.customer?.nama }})
                                </option>
                            </select>
                        </div>

                        <!-- Date -->
                        <div>
                            <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Picking <span class="text-red-500">*</span></label>
                            <input
                                type="date"
                                id="tanggal"
                                v-model="form.tanggal"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                required
                            />
                        </div>
                    </div>
                </div>

                <!-- SO Metadata Details -->
                <div class="md:col-span-2">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm h-full flex flex-col justify-between">
                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Detil Asal & Pelanggan</h2>

                            <div v-if="selectedSo" class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
                                <div>
                                    <span class="block text-xs text-gray-400">Customer Penerima:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedSo.customer?.nama }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400">Gudang Asal Barang:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedSo.warehouse?.nama }}</span>
                                </div>
                            </div>

                            <div v-else class="text-center py-10 text-sm text-gray-400 dark:text-gray-500 italic">
                                Silakan pilih Sales Order terlebih dahulu untuk melakukan alokasi picking FIFO secara otomatis.
                            </div>
                        </div>

                        <div v-if="selectedSo" class="pt-4 border-t border-gray-100 dark:border-gray-700 mt-4 text-xs text-gray-500 flex items-center gap-2 bg-blue-50 dark:bg-blue-900/20 p-3 rounded-xl border border-blue-100 dark:border-blue-800">
                            <AlertCircle class="w-5 h-5 text-blue-500 flex-shrink-0" />
                            <span><strong>Info FIFO Picking:</strong> Sistem secara otomatis melacak stok tertua di gudang pengirim dan merekomendasikan letak raknya di tabel bawah untuk diambil.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Suggested FIFO Picking Allocation Table -->
            <div v-if="selectedSo" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Alokasi FIFO Lokasi Rak Pengambilan</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Rekomendasi Letak Rak (Bin)</th>
                                <th class="px-6 py-4 text-center">Stok Tersedia Di Rak</th>
                                <th class="px-6 py-4 text-center">Jumlah Diambil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="(row, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-950 dark:text-white">{{ row.nama }}</div>
                                    <div class="font-mono text-xs text-gray-400 dark:text-gray-550">{{ row.kode }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        v-if="row.location_id"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-100 dark:border-blue-900"
                                    >
                                        <Layers class="w-3.5 h-3.5" />
                                        <span>{{ row.location_label }}</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 border border-red-150 dark:border-red-900"
                                    >
                                        <AlertCircle class="w-3.5 h-3.5" />
                                        <span>Stok Kosong</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center font-mono font-medium text-gray-800 dark:text-gray-300">
                                    {{ row.qty_available }} {{ row.singkatan }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5 max-w-[120px] mx-auto">
                                        <input
                                            type="number"
                                            v-model="row.qty_pick"
                                            min="1"
                                            class="block w-full px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                            required
                                        />
                                        <span class="text-xs text-gray-400 font-medium">{{ row.singkatan }}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.picking-lists.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    v-if="selectedSo"
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>Terbitkan Picking List</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
