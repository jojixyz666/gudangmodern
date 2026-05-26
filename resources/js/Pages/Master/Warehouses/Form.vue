<script setup>
import { computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Warehouse } from 'lucide-vue-next';

const props = defineProps({
    warehouse: { type: Object, default: null },
});

const isEdit = computed(() => !!props.warehouse);

const form = useForm({
    kode: props.warehouse?.kode || '',
    nama: props.warehouse?.nama || '',
    pic: props.warehouse?.pic || '',
    kapasitas: props.warehouse?.kapasitas || 0,
    alamat: props.warehouse?.alamat || '',
    is_active: props.warehouse ? !!props.warehouse.is_active : true,
});

const generateKode = () => {
    if (isEdit.value) return;
    const prefix = 'WH';
    const random = Math.floor(100 + Math.random() * 900);
    form.kode = `${prefix}-${random}`;
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('master.warehouses.update', props.warehouse.id));
    } else {
        form.post(route('master.warehouses.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('master.warehouses.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Gudang' : 'Tambah Gudang' }}
                </span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-4xl">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left Sidebar -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <Warehouse class="w-5 h-5 text-blue-500" />
                            <span>Profil Gudang</span>
                        </div>

                        <!-- Kode Gudang -->
                        <div>
                            <label for="kode" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Kode Gudang <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    id="kode"
                                    v-model="form.kode"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: WH-01"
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

                        <!-- Status Gudang -->
                        <div class="flex items-center pt-2">
                            <input
                                type="checkbox"
                                id="is_active"
                                v-model="form.is_active"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"
                            />
                            <label for="is_active" class="ml-2 block text-sm font-medium text-gray-900 dark:text-gray-300">
                                Gudang Aktif
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Form Fields -->
                <div class="md:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                        <!-- Nama Gudang -->
                        <div>
                            <label for="nama" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nama Gudang <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                id="nama"
                                v-model="form.nama"
                                class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Masukkan nama gudang..."
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-2 text-xs text-red-500">{{ form.errors.nama }}</p>
                        </div>

                        <!-- PIC & Kapasitas -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="pic" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">PIC / Penanggung Jawab (Nama)</label>
                                <input
                                    type="text"
                                    id="pic"
                                    v-model="form.pic"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Contoh: Heri Kurniawan"
                                />
                                <p v-if="form.errors.pic" class="mt-2 text-xs text-red-500">{{ form.errors.pic }}</p>
                            </div>

                            <div>
                                <label for="kapasitas" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Kapasitas Maksimal (Unit)</label>
                                <input
                                    type="number"
                                    id="kapasitas"
                                    v-model="form.kapasitas"
                                    min="0"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Isi 0 jika tidak dibatasi"
                                />
                                <p v-if="form.errors.kapasitas" class="mt-2 text-xs text-red-500">{{ form.errors.kapasitas }}</p>
                            </div>
                        </div>

                        <!-- Alamat -->
                        <div>
                            <label for="alamat" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alamat Lengkap Gudang</label>
                            <textarea
                                id="alamat"
                                v-model="form.alamat"
                                rows="4"
                                class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Masukkan alamat lengkap lokasi gudang fisik..."
                            ></textarea>
                            <p v-if="form.errors.alamat" class="mt-2 text-xs text-red-500">{{ form.errors.alamat }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-gray-50 dark:bg-gray-850 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('master.warehouses.index')"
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
                    <span>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Gudang' }}</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
