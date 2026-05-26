<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Plus, Trash2, ShoppingBag, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    customers: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    items: { type: Array, required: true },
});

const form = useForm({
    customer_id: '',
    warehouse_id: '',
    tanggal: new Date().toISOString().split('T')[0],
    alamat_pengiriman: '',
    catatan: '',
    items: [{ item_id: '', qty_order: 1, harga_jual: 0 }],
});

const onCustomerChange = () => {
    const selectedCust = props.customers.find(c => c.id === form.customer_id);
    if (selectedCust) {
        form.alamat_pengiriman = selectedCust.alamat || '';
    }
};

const addItemRow = () => {
    form.items.push({ item_id: '', qty_order: 1, harga_jual: 0 });
};

const removeItemRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const onItemChange = (index) => {
    const selectedItem = props.items.find(i => i.id === form.items[index].item_id);
    if (selectedItem) {
        form.items[index].harga_jual = selectedItem.harga_jual;
    }
};

const getSubtotal = (row) => {
    return (row.qty_order || 0) * (row.harga_jual || 0);
};

const grandTotal = computed(() => {
    return form.items.reduce((acc, row) => acc + getSubtotal(row), 0);
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};

// Check if selected quantity exceeds total stock level
const isStockInsufficient = (row) => {
    if (!row.item_id) return false;
    const item = props.items.find(i => i.id === row.item_id);
    return item ? (row.qty_order > item.total_stock) : false;
};

const getAvailableStock = (itemId) => {
    if (!itemId) return 0;
    const item = props.items.find(i => i.id === itemId);
    return item ? item.total_stock : 0;
};

const submit = () => {
    form.post(route('transactions.sales-orders.store'));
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Buat Sales Order Baru</span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Header/Customer Card -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                    <ShoppingBag class="w-5 h-5 text-blue-500" />
                    <span>Informasi Dokumen SO</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <!-- Customer -->
                    <div>
                        <label for="customer_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Customer / Pelanggan <span class="text-red-500">*</span></label>
                        <select
                            id="customer_id"
                            v-model="form.customer_id"
                            @change="onCustomerChange"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            required
                        >
                            <option value="">Pilih Customer</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.nama }} ({{ c.kode }})</option>
                        </select>
                        <p v-if="form.errors.customer_id" class="mt-1 text-xs text-red-500">{{ form.errors.customer_id }}</p>
                    </div>

                    <!-- Origin Warehouse -->
                    <div>
                        <label for="warehouse_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Warehouse Pengirim <span class="text-red-500">*</span></label>
                        <select
                            id="warehouse_id"
                            v-model="form.warehouse_id"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            required
                        >
                            <option value="">Pilih Gudang</option>
                            <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">{{ wh.nama }} ({{ wh.kode }})</option>
                        </select>
                        <p v-if="form.errors.warehouse_id" class="mt-1 text-xs text-red-500">{{ form.errors.warehouse_id }}</p>
                    </div>

                    <!-- Tanggal SO -->
                    <div>
                        <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal Order <span class="text-red-500">*</span></label>
                        <input
                            type="date"
                            id="tanggal"
                            v-model="form.tanggal"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                            required
                        />
                        <p v-if="form.errors.tanggal" class="mt-1 text-xs text-red-500">{{ form.errors.tanggal }}</p>
                    </div>
                </div>

                <!-- Delivery Address -->
                <div>
                    <label for="alamat_pengiriman" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alamat Pengiriman</label>
                    <textarea
                        id="alamat_pengiriman"
                        v-model="form.alamat_pengiriman"
                        rows="2"
                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        placeholder="Alamat pengiriman barang..."
                    ></textarea>
                </div>
            </div>

            <!-- Items Table Panel -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center bg-gray-50/20 dark:bg-gray-800/40">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Daftar Barang yang Dipesan</h2>
                    <button
                        type="button"
                        @click="addItemRow"
                        class="inline-flex items-center justify-center px-4 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md shadow-blue-500/10 transition-colors gap-1.5"
                    >
                        <Plus class="w-3.5 h-3.5" />
                        <span>Tambah Barang</span>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div v-for="(row, index) in form.items" :key="index" class="bg-gray-50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-150 dark:border-gray-700">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <!-- Select Item -->
                            <div class="flex-1 w-full">
                                <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Pilih Barang</label>
                                <select
                                    v-model="row.item_id"
                                    @change="onItemChange(index)"
                                    class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    required
                                >
                                    <option value="">— Pilih Barang —</option>
                                    <option v-for="item in items" :key="item.id" :value="item.id">
                                        {{ item.nama }} ({{ item.kode }})
                                    </option>
                                </select>
                            </div>

                            <!-- Quantity -->
                            <div class="w-full sm:w-28">
                                <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Kuantitas</label>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        v-model="row.qty_order"
                                        min="1"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono text-center"
                                        required
                                    />
                                    <span class="text-xs text-gray-400 font-medium">
                                        {{ items.find(i => i.id === row.item_id)?.unit?.singkatan || '' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Unit Price -->
                            <div class="w-full sm:w-44">
                                <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Harga Jual (Rp)</label>
                                <input
                                    type="number"
                                    v-model="row.harga_jual"
                                    min="0"
                                    class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    required
                                />
                            </div>

                            <!-- Subtotal -->
                            <div class="w-full sm:w-40 font-mono text-right sm:pt-4">
                                <span class="block sm:hidden text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Subtotal</span>
                                <div class="font-bold text-sm text-gray-900 dark:text-white">{{ formatCurrency(getSubtotal(row)) }}</div>
                            </div>

                            <!-- Delete Button -->
                            <div class="sm:pt-4 self-end sm:self-center">
                                <button
                                    type="button"
                                    @click="removeItemRow(index)"
                                    :disabled="form.items.length === 1"
                                    class="p-2 text-gray-400 hover:text-red-500 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700/50 rounded-lg transition-colors disabled:opacity-30"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Real-time Stock Availability Warning -->
                        <div v-if="row.item_id" class="mt-2.5 flex items-center justify-between bg-white dark:bg-gray-800 px-3.5 py-2 rounded-lg border border-gray-150 dark:border-gray-750 text-xs">
                            <span class="text-gray-500">Stok Tersedia (Global): <span class="font-bold font-mono text-gray-800 dark:text-gray-200">{{ getAvailableStock(row.item_id) }}</span></span>
                            
                            <span v-if="isStockInsufficient(row)" class="flex items-center gap-1 text-yellow-600 dark:text-yellow-400 font-semibold bg-yellow-50 dark:bg-yellow-900/30 px-2 py-0.5 rounded border border-yellow-100 dark:border-yellow-900">
                                <AlertCircle class="w-3.5 h-3.5" />
                                <span>Kuantitas melebihi stok global!</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Grand Total & Notes Panel -->
                <div class="p-6 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-150 dark:border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div class="md:col-span-2">
                        <label for="catatan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Catatan Internal SO</label>
                        <textarea
                            id="catatan"
                            v-model="form.catatan"
                            rows="2"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Catatan penjualan, term pembayaran, dll..."
                        ></textarea>
                    </div>

                    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-200 dark:border-gray-700 text-right space-y-2">
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Total Nilai Penjualan</div>
                        <div class="text-2xl font-black text-blue-600 dark:text-blue-400 font-mono">{{ formatCurrency(grandTotal) }}</div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.sales-orders.index')"
                    class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>Terbitkan SO</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
