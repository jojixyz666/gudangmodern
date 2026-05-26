<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { router, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Trash2, Plus, ArrowLeft, Save, Warehouse, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    warehouses: { type: Array, required: true },
    warehouseFromId: { type: [String, Number], default: '' },
    warehouseToId: { type: [String, Number], default: '' },
    availableStocks: { type: Array, default: () => [] },
    destinationLocations: { type: Array, default: () => [] },
});

const form = useForm({
    warehouse_from_id: props.warehouseFromId || '',
    warehouse_to_id: props.warehouseToId || '',
    tanggal: new Date().toISOString().substr(0, 10),
    catatan: '',
    items: [],
});

// Watch warehouse selections to reload dynamic options
const reloadData = () => {
    router.get(route('transactions.transfers.create'), {
        warehouse_from_id: form.warehouse_from_id,
        warehouse_to_id: form.warehouse_to_id,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const handleFromWarehouseChange = () => {
    form.items = [];
    reloadData();
};

const handleToWarehouseChange = () => {
    reloadData();
};

// Available stocks that haven't been selected yet (or can be selected)
const getStockLabel = (stock) => {
    const locLabel = stock.location
        ? `${stock.location.zona}-${stock.location.rak}-${stock.location.kolom}-${stock.location.baris}`
        : 'Tanpa Lokasi';
    return `${stock.item.kode} - ${stock.item.nama} (Lokasi: ${locLabel}, Stok: ${stock.qty} ${stock.item.unit.singkatan})`;
};

const getDestinationLocationLabel = (loc) => {
    return `${loc.zona}-${loc.rak}-${loc.kolom}-${loc.baris}`;
};

const addItemRow = () => {
    form.items.push({
        stock_index: '', // store the selected stock index from props.availableStocks
        item_id: '',
        qty: 1,
        unit_id: '',
        location_from_id: '',
        location_to_id: '',
        qty_available: 0,
        unit_label: '',
    });
};

const removeItemRow = (index) => {
    form.items.splice(index, 1);
};

const handleStockSelection = (index) => {
    const selectedIndex = form.items[index].stock_index;
    if (selectedIndex !== '') {
        const stock = props.availableStocks[selectedIndex];
        form.items[index].item_id = stock.item_id;
        form.items[index].location_from_id = stock.location_id;
        form.items[index].unit_id = stock.unit_id;
        form.items[index].qty_available = stock.qty;
        form.items[index].unit_label = stock.item.unit.singkatan;
        form.items[index].qty = Math.min(1, stock.qty);
    } else {
        form.items[index].item_id = '';
        form.items[index].location_from_id = '';
        form.items[index].unit_id = '';
        form.items[index].qty_available = 0;
        form.items[index].unit_label = '';
        form.items[index].qty = 1;
    }
};

const submit = () => {
    form.post(route('transactions.transfers.store'), {
        onSuccess: () => {
            // Managed by Laravel flash
        }
    });
};

// Initialize with one item row if warehouses are selected
if (props.warehouseFromId && props.warehouseToId && form.items.length === 0) {
    addItemRow();
}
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Buat Transfer Stok</span>
            </div>
        </template>

        <div class="max-w-6xl mx-auto">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Main Form Card -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2 border-b border-gray-150 dark:border-gray-700 pb-3">
                        <Warehouse class="w-5 h-5 text-blue-600" />
                        <span>Informasi Transfer</span>
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Origin Warehouse -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Gudang Asal
                            </label>
                            <select
                                v-model="form.warehouse_from_id"
                                @change="handleFromWarehouseChange"
                                class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="" disabled>Pilih Gudang Asal</option>
                                <option
                                    v-for="wh in warehouses"
                                    :key="wh.id"
                                    :value="wh.id"
                                    :disabled="wh.id === form.warehouse_to_id"
                                >
                                    {{ wh.kode }} - {{ wh.nama }}
                                </option>
                            </select>
                            <span v-if="form.errors.warehouse_from_id" class="text-xs text-red-500 mt-1 block">
                                {{ form.errors.warehouse_from_id }}
                            </span>
                        </div>

                        <!-- Destination Warehouse -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Gudang Tujuan
                            </label>
                            <select
                                v-model="form.warehouse_to_id"
                                @change="handleToWarehouseChange"
                                class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="" disabled>Pilih Gudang Tujuan</option>
                                <option
                                    v-for="wh in warehouses"
                                    :key="wh.id"
                                    :value="wh.id"
                                    :disabled="wh.id === form.warehouse_from_id"
                                >
                                    {{ wh.kode }} - {{ wh.nama }}
                                </option>
                            </select>
                            <span v-if="form.errors.warehouse_to_id" class="text-xs text-red-500 mt-1 block">
                                {{ form.errors.warehouse_to_id }}
                            </span>
                        </div>

                        <!-- Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Tanggal Transfer
                            </label>
                            <input
                                type="date"
                                v-model="form.tanggal"
                                class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                                required
                            />
                            <span v-if="form.errors.tanggal" class="text-xs text-red-500 mt-1 block">
                                {{ form.errors.tanggal }}
                            </span>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Catatan (Opsional)
                        </label>
                        <textarea
                            v-model="form.catatan"
                            rows="2"
                            placeholder="Alasan transfer atau instruksi khusus ekspedisi..."
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                        ></textarea>
                    </div>
                </div>

                <!-- Items Grid Card -->
                <div v-if="form.warehouse_from_id && form.warehouse_to_id" class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-150 dark:border-gray-700 pb-3">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            Daftar Barang Transfer
                        </h3>
                        <button
                            type="button"
                            @click="addItemRow"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-all duration-150"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>Tambah Item</span>
                        </button>
                    </div>

                    <div v-if="form.items.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400 text-sm">
                        <AlertTriangle class="w-8 h-8 mx-auto text-yellow-500 mb-2" />
                        <p class="font-medium">Belum ada barang ditambahkan</p>
                        <p class="text-xs">Klik tombol "Tambah Item" di atas untuk mulai mengisi barang.</p>
                    </div>

                    <div class="space-y-4">
                        <div
                            v-for="(item, index) in form.items"
                            :key="index"
                            class="flex flex-col md:flex-row gap-4 p-4 rounded-xl border border-gray-150 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/20 items-end"
                        >
                            <!-- Select Item Stock -->
                            <div class="w-full md:flex-1">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                    Pilih Barang (Stok Asal)
                                </label>
                                <select
                                    v-model="item.stock_index"
                                    @change="handleStockSelection(index)"
                                    class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm"
                                    required
                                >
                                    <option value="" disabled>Pilih Barang & Rak Asal</option>
                                    <option
                                        v-for="(stock, stockIdx) in availableStocks"
                                        :key="stock.id"
                                        :value="stockIdx"
                                    >
                                        {{ getStockLabel(stock) }}
                                    </option>
                                </select>
                            </div>

                            <!-- Destination Location -->
                            <div class="w-full md:w-60">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                    Rak Lokasi Tujuan
                                </label>
                                <select
                                    v-model="item.location_to_id"
                                    class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm"
                                    required
                                >
                                    <option value="" disabled>Pilih Rak Tujuan</option>
                                    <option
                                        v-for="loc in destinationLocations"
                                        :key="loc.id"
                                        :value="loc.id"
                                    >
                                        {{ getDestinationLocationLabel(loc) }}
                                    </option>
                                </select>
                            </div>

                            <!-- Qty Input -->
                            <div class="w-full md:w-40 flex items-center gap-2">
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                        Jumlah Transfer
                                    </label>
                                    <div class="relative">
                                        <input
                                            type="number"
                                            v-model.number="item.qty"
                                            :max="item.qty_available"
                                            min="1"
                                            class="w-full pl-3 pr-12 py-2 rounded-lg border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm"
                                            required
                                        />
                                        <span class="absolute right-3 top-2 text-xs text-gray-400 font-medium">
                                            {{ item.unit_label || 'pcs' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Remove Row Action -->
                            <div class="w-full md:w-auto">
                                <button
                                    type="button"
                                    @click="removeItemRow(index)"
                                    class="p-2 text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                >
                                    <Trash2 class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Area -->
                <div class="flex items-center justify-end gap-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <Link
                        :href="route('transactions.transfers.index')"
                        class="px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700/50 rounded-xl transition-colors"
                    >
                        Batal
                    </Link>
                    <button
                        v-if="form.warehouse_from_id && form.warehouse_to_id && form.items.length > 0"
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                    >
                        <Save class="w-4 h-4" />
                        <span>Simpan Draft</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
