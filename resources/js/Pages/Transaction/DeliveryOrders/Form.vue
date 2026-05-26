<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, FileText, Truck, Calendar, Layers } from 'lucide-vue-next';

const props = defineProps({
    pickingLists: { type: Array, required: true },
    selectedPl: { type: Object, default: null },
    plId: { type: [String, Number], default: '' },
});

const selectedPlId = ref(props.plId || '');

const form = useForm({
    picking_list_id: props.plId || '',
    tanggal: new Date().toISOString().split('T')[0],
    no_resi: '',
    kurir: '',
    nama_kendaraan: '',
    catatan: '',
});

const loadPlDetails = () => {
    if (selectedPlId.value) {
        router.get(route('transactions.delivery-orders.create'), {
            picking_list_id: selectedPlId.value,
        }, {
            preserveState: true,
            only: ['selectedPl', 'plId'],
            onSuccess: () => {
                form.picking_list_id = selectedPlId.value;
            }
        });
    } else {
        router.get(route('transactions.delivery-orders.create'));
    }
};

const formatLabel = (loc) => {
    if (!loc) return '—';
    return [loc.zona, loc.rak, loc.kolom, loc.baris].filter(Boolean).join('-');
};

const submit = () => {
    form.post(route('transactions.delivery-orders.store'));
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Terbitkan Surat Jalan (DO)</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Reference PL Selector & Ekspedisi -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Select PL & General -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <FileText class="w-5 h-5 text-blue-500" />
                            <span>Referensi PL</span>
                        </div>

                        <!-- PL Selection -->
                        <div>
                            <label for="pl_select" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Pilih Picking List <span class="text-red-500">*</span></label>
                            <select
                                id="pl_select"
                                v-model="selectedPlId"
                                @change="loadPlDetails"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Pilih PL Selesai —</option>
                                <option v-for="pl in pickingLists" :key="pl.id" :value="pl.id">
                                    {{ pl.no_pl }} ({{ pl.sales_order?.customer?.nama }})
                                </option>
                            </select>
                        </div>

                        <!-- Date -->
                        <div>
                            <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Pengiriman <span class="text-red-500">*</span></label>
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

                <!-- Expedition & Shipping Meta -->
                <div class="md:col-span-2">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm h-full flex flex-col justify-between">
                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                                <Truck class="w-4 h-4 text-blue-500" />
                                <span>Informasi Ekspedisi & Kendaraan</span>
                            </h2>

                            <div v-if="selectedPl" class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                <!-- Courier -->
                                <div>
                                    <label for="kurir" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Jasa Kurir / Ekspedisi</label>
                                    <input
                                        type="text"
                                        id="kurir"
                                        v-model="form.kurir"
                                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                        placeholder="Contoh: JNE, GoSend, Driver Riko"
                                    />
                                </div>

                                <!-- Resi -->
                                <div>
                                    <label for="no_resi" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Nomor Resi / Surat Pengantar</label>
                                    <input
                                        type="text"
                                        id="no_resi"
                                        v-model="form.no_resi"
                                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                        placeholder="Contoh: JN-998822"
                                    />
                                </div>

                                <!-- Vehicle -->
                                <div>
                                    <label for="nama_kendaraan" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Armada / No. Plat Kendaraan</label>
                                    <input
                                        type="text"
                                        id="nama_kendaraan"
                                        v-model="form.nama_kendaraan"
                                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                        placeholder="Contoh: Mobil Box B-1234-CD"
                                    />
                                </div>
                            </div>

                            <div v-else class="text-center py-10 text-sm text-gray-400 dark:text-gray-500 italic">
                                Silakan pilih Nomor Picking List terlebih dahulu untuk memuat rincian armada dan tujuan pengiriman.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items list inside Pl -->
            <div v-if="selectedPl" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rincian Barang yang Dikirim</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Berikut adalah daftar barang hasil pengambilan fisik yang siap dikirim ke customer.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Lokasi Rak Pengambilan (Bin)</th>
                                <th class="px-6 py-4 text-center">Jumlah Harus Dikirim (Hasil Picking)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="item in selectedPl.items" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                    {{ item.item?.nama }}
                                    <p class="font-mono text-xs text-gray-400 mt-0.5">{{ item.item?.kode }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-100 dark:border-blue-900">
                                        <Layers class="w-3.5 h-3.5" />
                                        <span>{{ formatLabel(item.location) }}</span>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center font-mono font-bold text-gray-800 dark:text-gray-200">
                                    {{ item.qty_actual }} {{ item.unit?.singkatan }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.delivery-orders.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    v-if="selectedPl"
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>Terbitkan Surat Jalan (DO)</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
