<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, RotateCcw, Truck, FileCheck, Layers } from 'lucide-vue-next';

const props = defineProps({
    activeGrs: { type: Array, required: true },
    selectedGr: { type: Object, default: null },
    suppliers: { type: Array, required: true },
    grId: { type: [String, Number], default: '' },
});

const selectedGrId = ref(props.grId || '');

const form = useForm({
    supplier_id: props.selectedGr?.purchase_order?.supplier_id || '',
    goods_receipt_id: props.grId || '',
    tanggal: new Date().toISOString().split('T')[0],
    alasan: '',
    items: [],
});

const loadGrDetails = () => {
    if (selectedGrId.value) {
        router.get(route('transactions.supplier-returns.create'), {
            goods_receipt_id: selectedGrId.value,
        }, {
            preserveState: true,
            only: ['selectedGr', 'grId'],
            onSuccess: () => {
                form.goods_receipt_id = selectedGrId.value;
                initializeItems();
            }
        });
    } else {
        router.get(route('transactions.supplier-returns.create'));
    }
};

const initializeItems = () => {
    if (props.selectedGr) {
        form.supplier_id = props.selectedGr.purchase_order?.supplier_id || '';
        form.items = props.selectedGr.items.map(item => {
            return {
                item_id: item.item_id,
                nama: item.item?.nama,
                kode: item.item?.kode,
                singkatan: item.item?.unit?.singkatan,
                unit_id: item.item?.unit_id,
                location_id: item.location_id,
                location_label: [item.location?.zona, item.location?.rak, item.location?.kolom, item.location?.baris].filter(Boolean).join('-'),
                qty_received: item.qty_received,
                qty: 1, // default return qty
                catatan: '',
            };
        });
    } else {
        form.items = [];
    }
};

onMounted(() => {
    initializeItems();
});

watch(() => props.selectedGr, () => {
    initializeItems();
});

const submit = () => {
    form.post(route('transactions.supplier-returns.store'));
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.supplier-returns.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Buat Retur Supplier</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Reference GR and General Metadata -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Select GR Reference -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <RotateCcw class="w-5 h-5 text-blue-500" />
                            <span>Referensi GR</span>
                        </div>

                        <!-- GR Selection -->
                        <div>
                            <label for="gr_select" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Pilih Penerimaan Barang (GR) <span class="text-red-500">*</span></label>
                            <select
                                id="gr_select"
                                v-model="selectedGrId"
                                @change="loadGrDetails"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Pilih Nomor GR —</option>
                                <option v-for="gr in activeGrs" :key="gr.id" :value="gr.id">
                                    {{ gr.no_gr }} ({{ gr.purchase_order?.supplier?.nama }})
                                </option>
                            </select>
                        </div>

                        <!-- Return Date -->
                        <div>
                            <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Retur <span class="text-red-500">*</span></label>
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

                <!-- GR Details and Main Reason -->
                <div class="md:col-span-2">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm h-full flex flex-col justify-between">
                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Informasi Asal & Supplier</h2>

                            <div v-if="selectedGr" class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
                                <div>
                                    <span class="block text-xs text-gray-400">Supplier Tujuan Retur:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedGr.purchase_order?.supplier?.nama }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400">Gudang Asal Barang:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedGr.warehouse?.nama }}</span>
                                </div>
                            </div>

                            <div v-else class="text-center py-10 text-sm text-gray-400 dark:text-gray-500 italic">
                                Silakan pilih Nomor GR terlebih dahulu untuk memuat rincian barang retur.
                            </div>
                        </div>

                        <!-- Return main reason -->
                        <div v-if="selectedGr" class="pt-4 border-t border-gray-100 dark:border-gray-700 mt-4">
                            <label for="alasan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alasan Pengembalian (Retur)</label>
                            <textarea
                                id="alasan"
                                v-model="form.alasan"
                                rows="2"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Tulis alasan utama pengembalian barang ke supplier..."
                                required
                            ></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items to Return Form -->
            <div v-if="selectedGr" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Diretur</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tentukan jumlah barang yang ingin dikembalikan dan berikan catatan per barang.</p>
                </div>

                <div class="p-6 space-y-4">
                    <div v-for="(row, index) in form.items" :key="index" class="bg-gray-50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-150 dark:border-gray-700 space-y-4">
                        <!-- Product Title and location -->
                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-2">
                            <div>
                                <span class="font-bold text-gray-900 dark:text-white">{{ row.nama }}</span>
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400 ml-2">({{ row.kode }})</span>
                            </div>
                            <div class="flex items-center gap-1 text-xs font-mono font-bold text-blue-700 dark:text-blue-400">
                                <Layers class="w-3.5 h-3.5 text-gray-400" />
                                <span>Lokasi Rak: {{ row.location_label }}</span>
                            </div>
                        </div>

                        <!-- Fields Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Qty received in GR -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Jumlah Diterima (GR)</label>
                                <div class="px-3 py-2 bg-gray-100 dark:bg-gray-800 rounded-xl text-sm font-semibold font-mono text-gray-800 dark:text-gray-200">
                                    {{ row.qty_received }} {{ row.singkatan }}
                                </div>
                            </div>

                            <!-- Return Qty -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Kuantitas Diretur</label>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        v-model="row.qty"
                                        min="0"
                                        :max="row.qty_received"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                        required
                                    />
                                    <span class="text-xs text-gray-400 font-medium">{{ row.singkatan }}</span>
                                </div>
                            </div>

                            <!-- Catatan / Kerusakan -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Catatan Khusus Barang</label>
                                <input
                                    type="text"
                                    v-model="row.catatan"
                                    class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Contoh: Barang cacat produksi / pecah"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.supplier-returns.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    v-if="selectedGr"
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>Konfirmasi Retur</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
