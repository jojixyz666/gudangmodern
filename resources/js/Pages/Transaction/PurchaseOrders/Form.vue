<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Plus, Trash2, ShoppingBag } from 'lucide-vue-next';

const props = defineProps({
    purchaseOrder: { type: Object, default: null },
    suppliers: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    items: { type: Array, required: true },
});

const isEdit = computed(() => !!props.purchaseOrder);

// Setup form items
const initialItems = props.purchaseOrder?.items?.map(i => ({
    item_id: i.item_id,
    qty_order: i.qty_order,
    harga_beli: i.harga_beli,
})) ?? [{ item_id: '', qty_order: 1, harga_beli: 0 }];

const form = useForm({
    supplier_id: props.purchaseOrder?.supplier_id || '',
    warehouse_id: props.purchaseOrder?.warehouse_id || '',
    tanggal: props.purchaseOrder?.tanggal ? new Date(props.purchaseOrder.tanggal).toISOString().split('T')[0] : new Date().toISOString().split('T')[0],
    tanggal_pengiriman: props.purchaseOrder?.tanggal_pengiriman ? new Date(props.purchaseOrder.tanggal_pengiriman).toISOString().split('T')[0] : '',
    catatan: props.purchaseOrder?.catatan || '',
    items: initialItems,
});

const addItemRow = () => {
    form.items.push({ item_id: '', qty_order: 1, harga_beli: 0 });
};

const removeItemRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const onItemChange = (index) => {
    const selectedItem = props.items.find(i => i.id === form.items[index].item_id);
    if (selectedItem) {
        form.items[index].harga_beli = selectedItem.harga_beli;
    }
};

const getSubtotal = (row) => {
    return (row.qty_order || 0) * (row.harga_beli || 0);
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

const submit = () => {
    if (isEdit.value) {
        form.put(route('transactions.purchase-orders.update', props.purchaseOrder.id));
    } else {
        form.post(route('transactions.purchase-orders.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.purchase-orders.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Purchase Order' : 'Buat Purchase Order Baru' }}
                </span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Header/Supplier/Warehouse Card -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                    <ShoppingBag class="w-5 h-5 text-blue-500" />
                    <span>Informasi Dokumen PO</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <!-- Supplier -->
                    <div>
                        <label for="supplier_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Supplier <span class="text-red-500">*</span></label>
                        <select
                            id="supplier_id"
                            v-model="form.supplier_id"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            required
                        >
                            <option value="">Pilih Supplier</option>
                            <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">{{ sup.nama }} ({{ sup.kode }})</option>
                        </select>
                        <p v-if="form.errors.supplier_id" class="mt-1 text-xs text-red-500">{{ form.errors.supplier_id }}</p>
                    </div>

                    <!-- Warehouse -->
                    <div>
                        <label for="warehouse_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Gudang Tujuan <span class="text-red-500">*</span></label>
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

                    <!-- Tanggal PO -->
                    <div>
                        <label for="tanggal" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tanggal PO <span class="text-red-500">*</span></label>
                        <input
                            type="date"
                            id="tanggal"
                            v-model="form.tanggal"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                            required
                        />
                        <p v-if="form.errors.tanggal" class="mt-1 text-xs text-red-500">{{ form.errors.tanggal }}</p>
                    </div>

                    <!-- Tanggal Estimasi Pengiriman -->
                    <div>
                        <label for="tanggal_pengiriman" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Estimasi Pengiriman</label>
                        <input
                            type="date"
                            id="tanggal_pengiriman"
                            v-model="form.tanggal_pengiriman"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                        />
                        <p v-if="form.errors.tanggal_pengiriman" class="mt-1 text-xs text-red-500">{{ form.errors.tanggal_pengiriman }}</p>
                    </div>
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
                    <div v-for="(row, index) in form.items" :key="index" class="flex flex-col sm:flex-row items-start sm:items-center gap-4 bg-gray-50 dark:bg-gray-700/20 p-4 rounded-xl border border-gray-150 dark:border-gray-700">
                        <!-- Select Item -->
                        <div class="flex-1 w-full">
                            <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Pilih Barang</label>
                            <select
                                v-model="row.item_id"
                                @change="onItemChange(index)"
                                class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required
                            >
                                <option value="">— Cari / Pilih Barang —</option>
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

                        <!-- Unit Purchase Price -->
                        <div class="w-full sm:w-44">
                            <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Harga Beli (Rp)</label>
                            <input
                                type="number"
                                v-model="row.harga_beli"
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
                </div>

                <!-- Grand Total & Notes Panel -->
                <div class="p-6 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-150 dark:border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div class="md:col-span-2">
                        <label for="catatan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Catatan Internal</label>
                        <textarea
                            id="catatan"
                            v-model="form.catatan"
                            rows="2"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Tulis instruksi khusus pengiriman atau catatan internal PO..."
                        ></textarea>
                    </div>

                    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-200 dark:border-gray-700 text-right space-y-2">
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Estimasi Total Nilai PO</div>
                        <div class="text-2xl font-black text-blue-600 dark:text-blue-400 font-mono">{{ formatCurrency(grandTotal) }}</div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('transactions.purchase-orders.index')"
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
                    <span>{{ isEdit ? 'Simpan PO' : 'Buat PO' }}</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
