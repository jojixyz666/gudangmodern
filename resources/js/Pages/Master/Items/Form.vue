<script setup>
import { computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Package } from 'lucide-vue-next';

const props = defineProps({
    item: { type: Object, default: null },
    categories: { type: Array, required: true },
    units: { type: Array, required: true },
});

const isEdit = computed(() => !!props.item);

const form = useForm({
    kode: props.item?.kode || '',
    nama: props.item?.nama || '',
    category_id: props.item?.category_id || '',
    unit_id: props.item?.unit_id || '',
    harga_beli: props.item?.harga_beli || 0,
    harga_jual: props.item?.harga_jual || 0,
    stok_minimum: props.item?.stok_minimum || 0,
    stok_maksimum: props.item?.stok_maksimum || 0,
    berat: props.item?.berat || 0,
    dimensi: props.item?.dimensi || '',
    deskripsi: props.item?.deskripsi || '',
    is_active: props.item ? !!props.item.is_active : true,
});

const generateKode = () => {
    if (isEdit.value) return;
    const prefix = 'BRG';
    const timestamp = Date.now().toString().slice(-6);
    const random = Math.floor(100 + Math.random() * 900);
    form.kode = `${prefix}-${timestamp}-${random}`;
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('master.items.update', props.item.id));
    } else {
        form.post(route('master.items.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('master.items.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Barang' : 'Tambah Barang' }}
                </span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-4xl">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left Sidebar Details -->
                <div class="md:col-span-1 space-y-6">
                    <!-- General Details -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <Package class="w-5 h-5 text-blue-500" />
                            <span>Informasi Dasar</span>
                        </div>

                        <!-- Kode Barang -->
                        <div>
                            <label for="kode" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Kode Barang <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    id="kode"
                                    v-model="form.kode"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: BRG-001"
                                    :disabled="isEdit"
                                    required
                                />
                                <button
                                    v-if="!isEdit"
                                    type="button"
                                    @click="generateKode"
                                    class="px-3 py-2 text-xs font-semibold bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 rounded-xl text-gray-800 dark:text-gray-200 border border-gray-300 dark:border-gray-600 transition-colors"
                                >
                                    Auto
                                </button>
                            </div>
                            <p v-if="form.errors.kode" class="mt-2 text-xs text-red-500">{{ form.errors.kode }}</p>
                        </div>

                        <!-- Status Aktif -->
                        <div class="flex items-center pt-2">
                            <input
                                type="checkbox"
                                id="is_active"
                                v-model="form.is_active"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"
                            />
                            <label for="is_active" class="ml-2 block text-sm font-medium text-gray-900 dark:text-gray-300">
                                Barang Aktif
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Main Content -->
                <div class="md:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                        <!-- Nama Barang -->
                        <div>
                            <label for="nama" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nama Barang <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                id="nama"
                                v-model="form.nama"
                                class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Masukkan nama barang lengkap..."
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-2 text-xs text-red-500">{{ form.errors.nama }}</p>
                        </div>

                        <!-- Kategori & Satuan Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="category_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Kategori</label>
                                <select
                                    id="category_id"
                                    v-model="form.category_id"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                >
                                    <option value="">Pilih Kategori</option>
                                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.nama }}</option>
                                </select>
                                <p v-if="form.errors.category_id" class="mt-2 text-xs text-red-500">{{ form.errors.category_id }}</p>
                            </div>

                            <div>
                                <label for="unit_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Satuan Utama <span class="text-red-500">*</span></label>
                                <select
                                    id="unit_id"
                                    v-model="form.unit_id"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    required
                                >
                                    <option value="">Pilih Satuan</option>
                                    <option v-for="u in units" :key="u.id" :value="u.id">{{ u.nama }} ({{ u.singkatan }})</option>
                                </select>
                                <p v-if="form.errors.unit_id" class="mt-2 text-xs text-red-500">{{ form.errors.unit_id }}</p>
                            </div>
                        </div>

                        <!-- Harga Beli & Harga Jual Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="harga_beli" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Harga Beli (Rp) <span class="text-red-500">*</span></label>
                                <input
                                    type="number"
                                    id="harga_beli"
                                    v-model="form.harga_beli"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    required
                                />
                                <p v-if="form.errors.harga_beli" class="mt-2 text-xs text-red-500">{{ form.errors.harga_beli }}</p>
                            </div>

                            <div>
                                <label for="harga_jual" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Harga Jual (Rp) <span class="text-red-500">*</span></label>
                                <input
                                    type="number"
                                    id="harga_jual"
                                    v-model="form.harga_jual"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    required
                                />
                                <p v-if="form.errors.harga_jual" class="mt-2 text-xs text-red-500">{{ form.errors.harga_jual }}</p>
                            </div>
                        </div>

                        <!-- Limit Stock Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="stok_minimum" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Stok Minimum</label>
                                <input
                                    type="number"
                                    id="stok_minimum"
                                    v-model="form.stok_minimum"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                />
                                <p v-if="form.errors.stok_minimum" class="mt-2 text-xs text-red-500">{{ form.errors.stok_minimum }}</p>
                            </div>

                            <div>
                                <label for="stok_maksimum" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Stok Maksimum</label>
                                <input
                                    type="number"
                                    id="stok_maksimum"
                                    v-model="form.stok_maksimum"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                />
                                <p v-if="form.errors.stok_maksimum" class="mt-2 text-xs text-red-500">{{ form.errors.stok_maksimum }}</p>
                            </div>
                        </div>

                        <!-- Berat & Dimensi Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="berat" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Berat (kg)</label>
                                <input
                                    type="number"
                                    id="berat"
                                    v-model="form.berat"
                                    step="0.01"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                />
                                <p v-if="form.errors.berat" class="mt-2 text-xs text-red-500">{{ form.errors.berat }}</p>
                            </div>

                            <div>
                                <label for="dimensi" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Dimensi (P x L x T cm)</label>
                                <input
                                    type="text"
                                    id="dimensi"
                                    v-model="form.dimensi"
                                    placeholder="Contoh: 30x20x15"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                />
                                <p v-if="form.errors.dimensi" class="mt-2 text-xs text-red-500">{{ form.errors.dimensi }}</p>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div>
                            <label for="deskripsi" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Deskripsi Barang</label>
                            <textarea
                                id="deskripsi"
                                v-model="form.deskripsi"
                                rows="4"
                                class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Deskripsi detail spesifikasi barang..."
                            ></textarea>
                            <p v-if="form.errors.deskripsi" class="mt-2 text-xs text-red-500">{{ form.errors.deskripsi }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-gray-50 dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('master.items.index')"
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
                    <span>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Barang' }}</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
