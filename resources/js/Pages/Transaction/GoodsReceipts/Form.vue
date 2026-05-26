<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, FileCheck, MapPin, Calendar, Layers } from 'lucide-vue-next';

const props = defineProps({
    activePos: { type: Array, required: true },
    selectedPo: { type: Object, default: null },
    locations: { type: Array, default: () => [] },
    poId: { type: [String, Number], default: '' },
});

const selectedPoId = ref(props.poId || '');

const form = useForm({
    purchase_order_id: props.poId || '',
    tanggal: new Date().toISOString().split('T')[0],
    catatan: '',
    items: [],
});

const loadPoDetails = () => {
    if (selectedPoId.value) {
        router.get(route('transactions.goods-receipts.create'), {
            purchase_order_id: selectedPoId.value,
        }, {
            preserveState: true,
            only: ['selectedPo', 'locations', 'poId'],
            onSuccess: (page) => {
                form.purchase_order_id = selectedPoId.value;
                initializeItems();
            }
        });
    } else {
        router.get(route('transactions.goods-receipts.create'));
    }
};

const initializeItems = () => {
    if (props.selectedPo) {
        form.items = props.selectedPo.items.map(item => {
            const outstanding = item.qty_order - item.qty_received;
            return {
                purchase_order_item_id: item.id,
                item_id: item.item_id,
                nama: item.item?.nama,
                kode: item.item?.kode,
                singkatan: item.unit?.singkatan,
                qty_order: item.qty_order,
                qty_received_before: item.qty_received,
                qty_received: outstanding > 0 ? outstanding : 0,
                location_id: props.locations[0]?.id || '',
                batch: '',
                expired_at: '',
            };
        });
    } else {
        form.items = [];
    }
};

onMounted(() => {
    initializeItems();
});

watch(() => props.selectedPo, () => {
    initializeItems();
});

const formatLabel = (loc) => {
    return [loc.zona, loc.rak, loc.kolom, loc.baris].filter(Boolean).join('-');
};

const submit = () => {
    form.post(route('transactions.goods-receipts.store'));
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.goods-receipts.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Catat Penerimaan Barang</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Selector & Details -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Select PO & General Info -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <FileCheck class="w-5 h-5 text-blue-500" />
                            <span>Referensi PO</span>
                        </div>

                        <!-- PO Selection -->
                        <div>
                            <label for="po_select" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Pilih Purchase Order <span class="text-red-500">*</span></label>
                            <select
                                id="po_select"
                                v-model="selectedPoId"
                                @change="loadPoDetails"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Pilih PO Aktif —</option>
                                <option v-for="po in activePos" :key="po.id" :value="po.id">
                                    {{ po.no_po }} ({{ po.supplier?.nama }})
                                </option>
                            </select>
                        </div>

                        <!-- Date -->
                        <div>
                            <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Penerimaan <span class="text-red-500">*</span></label>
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

                <!-- Selected PO Metadata Card -->
                <div class="md:col-span-2">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm h-full flex flex-col justify-between">
                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Informasi Pengiriman & Supplier</h2>
                            
                            <div v-if="selectedPo" class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
                                <div>
                                    <span class="block text-xs text-gray-400">Supplier / Pengirim:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedPo.supplier?.nama }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400">Gudang Penyimpanan (Tujuan):</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedPo.warehouse?.nama }}</span>
                                </div>
                            </div>

                            <div v-else class="text-center py-10 text-sm text-gray-400 dark:text-gray-500 italic">
                                Silakan pilih Purchase Order terlebih dahulu untuk memuat rincian penerimaan barang.
                            </div>
                        </div>

                        <!-- Notes field -->
                        <div v-if="selectedPo" class="pt-4 border-t border-gray-100 dark:border-gray-700 mt-4">
                            <label for="catatan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Catatan Penerimaan</label>
                            <textarea
                                id="catatan"
                                v-model="form.catatan"
                                rows="2"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Tulis catatan jika ada barang rusak, selisih jumlah, dll..."
                            ></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Form List -->
            <div v-if="selectedPo" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian & Lokasi Putaway Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Input jumlah fisik aktual dan pilih lokasi penempatan rak (Bin) untuk penambahan stok.</p>
                </div>

                <div class="p-6 space-y-4">
                    <div v-for="(row, index) in form.items" :key="index" class="bg-gray-50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-150 dark:border-gray-700 space-y-4">
                        <!-- Product Title row -->
                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-2">
                            <div>
                                <span class="font-bold text-gray-900 dark:text-white">{{ row.nama }}</span>
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400 ml-2">({{ row.kode }})</span>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                Total Pesanan PO: <span class="font-bold font-mono">{{ row.qty_order }} {{ row.singkatan }}</span> | Diterima sebelumnya: <span class="font-bold font-mono text-blue-600 dark:text-blue-400">{{ row.qty_received_before }} {{ row.singkatan }}</span>
                            </div>
                        </div>

                        <!-- Fields Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <!-- Qty received this time -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Jumlah Diterima</label>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        v-model="row.qty_received"
                                        min="0"
                                        :max="row.qty_order - row.qty_received_before"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                        required
                                    />
                                    <span class="text-xs text-gray-400 font-medium">{{ row.singkatan }}</span>
                                </div>
                            </div>

                            <!-- Putaway Rack Selection -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Lokasi Rak Penempatan <span class="text-red-500">*</span></label>
                                <select
                                    v-model="row.location_id"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    required
                                >
                                    <option value="" disabled>Pilih Rak</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                        {{ formatLabel(loc) }}
                                    </option>
                                </select>
                            </div>

                            <!-- Batch Number -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Nomor Batch / Lot</label>
                                <input
                                    type="text"
                                    v-model="row.batch"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: LOT-B2"
                                />
                            </div>

                            <!-- Expired Date -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Tanggal Kadaluarsa</label>
                                <input
                                    type="date"
                                    v-model="row.expired_at"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.goods-receipts.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    v-if="selectedPo"
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>Konfirmasi Penerimaan</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
