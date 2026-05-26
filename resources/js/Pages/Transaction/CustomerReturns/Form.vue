<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, RotateCcw, User, FileText, Layers } from 'lucide-vue-next';

const props = defineProps({
    activeDos: { type: Array, required: true },
    selectedDo: { type: Object, default: null },
    locations: { type: Array, default: () => [] },
    customers: { type: Array, required: true },
    doId: { type: [String, Number], default: '' },
});

const selectedDoId = ref(props.doId || '');

const form = useForm({
    customer_id: props.selectedDo?.customer_id || '',
    delivery_order_id: props.doId || '',
    tanggal: new Date().toISOString().split('T')[0],
    alasan: '',
    items: [],
});

const loadDoDetails = () => {
    if (selectedDoId.value) {
        router.get(route('transactions.customer-returns.create'), {
            delivery_order_id: selectedDoId.value,
        }, {
            preserveState: true,
            only: ['selectedDo', 'locations', 'doId'],
            onSuccess: () => {
                form.delivery_order_id = selectedDoId.value;
                initializeItems();
            }
        });
    } else {
        router.get(route('transactions.customer-returns.create'));
    }
};

const initializeItems = () => {
    if (props.selectedDo) {
        form.customer_id = props.selectedDo.customer_id;
        form.items = props.selectedDo.picking_list?.items.map(item => {
            return {
                item_id: item.item_id,
                nama: item.item?.nama,
                kode: item.item?.kode,
                singkatan: item.unit?.singkatan,
                unit_id: item.unit_id,
                qty_sent: item.qty_actual,
                qty: 1, // default return qty
                kondisi: 'baik', // default condition
                location_id: props.locations[0]?.id || '', // target rack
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

watch(() => props.selectedDo, () => {
    initializeItems();
});

const formatLabel = (loc) => {
    return [loc.zona, loc.rak, loc.kolom, loc.baris].filter(Boolean).join('-');
};

const submit = () => {
    form.post(route('transactions.customer-returns.store'));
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Catat Retur Pelanggan</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Reference DO & Date selection -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Selector card -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <RotateCcw class="w-5 h-5 text-blue-500" />
                            <span>Referensi DO</span>
                        </div>

                        <!-- DO selection -->
                        <div>
                            <label for="do_select" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Pilih Delivery Order (DO) <span class="text-red-500">*</span></label>
                            <select
                                id="do_select"
                                v-model="selectedDoId"
                                @change="loadDoDetails"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Pilih Nomor DO —</option>
                                <option v-for="doObj in activeDos" :key="doObj.id" :value="doObj.id">
                                    {{ doObj.no_do }} ({{ doObj.customer?.nama }})
                                </option>
                            </select>
                        </div>

                        <!-- Date -->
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

                <!-- Customer Details & Alasan -->
                <div class="md:col-span-2">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm h-full flex flex-col justify-between">
                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                                <User class="w-4 h-4 text-blue-500" />
                                <span>Informasi Customer & Gudang Penerima</span>
                            </h2>

                            <div v-if="selectedDo" class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
                                <div>
                                    <span class="block text-xs text-gray-400">Customer Asal Barang:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedDo.customer?.nama }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400">Gudang Penerima Retur:</span>
                                    <span class="font-bold text-gray-900 dark:text-white text-base mt-1 block">{{ selectedDo.picking_list?.sales_order?.warehouse?.nama }}</span>
                                </div>
                            </div>

                            <div v-else class="text-center py-10 text-sm text-gray-400 dark:text-gray-500 italic">
                                Silakan pilih Nomor Delivery Order terlebih dahulu untuk memuat rincian barang retur.
                            </div>
                        </div>

                        <!-- Reason field -->
                        <div v-if="selectedDo" class="pt-4 border-t border-gray-100 dark:border-gray-700 mt-4">
                            <label for="alasan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alasan Retur Pelanggan</label>
                            <textarea
                                id="alasan"
                                v-model="form.alasan"
                                rows="2"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Alasan customer mengajukan pengembalian..."
                                required
                            ></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items checklist -->
            <div v-if="selectedDo" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Diretur</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Input jumlah retur, kondisi barang (retur *baik* akan langsung menambah stok rak), dan tentukan rak lokasi penempatannya.</p>
                </div>

                <div class="p-6 space-y-4">
                    <div v-for="(row, index) in form.items" :key="index" class="bg-gray-50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-150 dark:border-gray-700 space-y-4">
                        <!-- Product Title -->
                        <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-2">
                            <div>
                                <span class="font-bold text-gray-900 dark:text-white">{{ row.nama }}</span>
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400 ml-2">({{ row.kode }})</span>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                Total Kirim DO: <span class="font-bold font-mono text-blue-600 dark:text-blue-400">{{ row.qty_sent }} {{ row.singkatan }}</span>
                            </div>
                        </div>

                        <!-- Fields Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <!-- Qty Returned -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Jumlah Retur</label>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        v-model="row.qty"
                                        min="1"
                                        :max="row.qty_sent"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                        required
                                    />
                                    <span class="text-xs text-gray-400 font-medium">{{ row.singkatan }}</span>
                                </div>
                            </div>

                            <!-- Condition -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Kondisi Barang</label>
                                <select
                                    v-model="row.kondisi"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    required
                                >
                                    <option value="baik">Kondisi Baik (Masuk Stok)</option>
                                    <option value="rusak">Kondisi Rusak (Karantina / Buang)</option>
                                </select>
                            </div>

                            <!-- Target Putaway Rack -->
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

                            <!-- Catatan khusus -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Keterangan Tambahan</label>
                                <input
                                    type="text"
                                    v-model="row.catatan"
                                    class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Contoh: Salah kirim ukuran / warna"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.customer-returns.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    v-if="selectedDo"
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
