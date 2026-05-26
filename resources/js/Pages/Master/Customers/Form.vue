<script setup>
import { computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Users } from 'lucide-vue-next';

const props = defineProps({
    customer: { type: Object, default: null },
});

const isEdit = computed(() => !!props.customer);

const form = useForm({
    kode: props.customer?.kode || '',
    nama: props.customer?.nama || '',
    kontak_person: props.customer?.kontak_person || '',
    telepon: props.customer?.telepon || '',
    email: props.customer?.email || '',
    alamat: props.customer?.alamat || '',
    kota: props.customer?.kota || '',
    npwp: props.customer?.npwp || '',
    tipe: props.customer?.tipe || 'retail',
    status: props.customer?.status || 'aktif',
});

const generateKode = () => {
    if (isEdit.value) return;
    const prefix = 'CST';
    const random = Math.floor(1000 + Math.random() * 9000);
    form.kode = `${prefix}-${random}`;
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('master.customers.update', props.customer.id));
    } else {
        form.post(route('master.customers.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('master.customers.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}
                </span>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-4xl">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left Sidebar Details -->
                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                        <div class="flex items-center space-x-3 text-gray-800 dark:text-gray-200 font-semibold border-b border-gray-100 dark:border-gray-700 pb-3">
                            <Users class="w-5 h-5 text-blue-500" />
                            <span>Profil Pelanggan</span>
                        </div>

                        <!-- Kode Pelanggan -->
                        <div>
                            <label for="kode" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Kode Pelanggan <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <input
                                    type="text"
                                    id="kode"
                                    v-model="form.kode"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: CST-001"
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

                        <!-- Tipe Pelanggan -->
                        <div>
                            <label for="tipe" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Tipe Pelanggan</label>
                            <select
                                id="tipe"
                                v-model="form.tipe"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            >
                                <option value="retail">Retail</option>
                                <option value="grosir">Grosir</option>
                                <option value="distributor">Distributor</option>
                            </select>
                            <p v-if="form.errors.tipe" class="mt-2 text-xs text-red-500">{{ form.errors.tipe }}</p>
                        </div>

                        <!-- Status Pelanggan -->
                        <div>
                            <label for="status" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Status</label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            >
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                            <p v-if="form.errors.status" class="mt-2 text-xs text-red-500">{{ form.errors.status }}</p>
                        </div>
                    </div>
                </div>

                <!-- Right Form Fields -->
                <div class="md:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                        <!-- Nama Pelanggan -->
                        <div>
                            <label for="nama" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nama Pelanggan / Outlet <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                id="nama"
                                v-model="form.nama"
                                class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Masukkan nama PT, CV, toko, atau nama perorangan..."
                                required
                            />
                            <p v-if="form.errors.nama" class="mt-2 text-xs text-red-500">{{ form.errors.nama }}</p>
                        </div>

                        <!-- Kontak Person & NPWP -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="kontak_person" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nama Kontak Person (PIC)</label>
                                <input
                                    type="text"
                                    id="kontak_person"
                                    v-model="form.kontak_person"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Contoh: Rian Pratama"
                                />
                                <p v-if="form.errors.kontak_person" class="mt-2 text-xs text-red-500">{{ form.errors.kontak_person }}</p>
                            </div>

                            <div>
                                <label for="npwp" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">NPWP Pelanggan</label>
                                <input
                                    type="text"
                                    id="npwp"
                                    v-model="form.npwp"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: 01.234.567.8-901.000"
                                />
                                <p v-if="form.errors.npwp" class="mt-2 text-xs text-red-500">{{ form.errors.npwp }}</p>
                            </div>
                        </div>

                        <!-- Telepon & Email -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="telepon" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">No. Telepon / HP</label>
                                <input
                                    type="tel"
                                    id="telepon"
                                    v-model="form.telepon"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: 08123456789"
                                />
                                <p v-if="form.errors.telepon" class="mt-2 text-xs text-red-500">{{ form.errors.telepon }}</p>
                            </div>

                            <div>
                                <label for="email" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alamat Email</label>
                                <input
                                    type="email"
                                    id="email"
                                    v-model="form.email"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                                    placeholder="Contoh: customer@mail.com"
                                />
                                <p v-if="form.errors.email" class="mt-2 text-xs text-red-500">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <!-- Kota & Alamat -->
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label for="kota" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Kota</label>
                                <input
                                    type="text"
                                    id="kota"
                                    v-model="form.kota"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Contoh: Jakarta Barat, Surabaya"
                                />
                                <p v-if="form.errors.kota" class="mt-2 text-xs text-red-500">{{ form.errors.kota }}</p>
                            </div>

                            <div>
                                <label for="alamat" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Alamat Lengkap</label>
                                <textarea
                                    id="alamat"
                                    v-model="form.alamat"
                                    rows="3"
                                    class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                    placeholder="Masukkan alamat pengiriman / kantor..."
                                ></textarea>
                                <p v-if="form.errors.alamat" class="mt-2 text-xs text-red-500">{{ form.errors.alamat }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end space-x-3 bg-gray-50 dark:bg-gray-850 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <Link
                    :href="route('master.customers.index')"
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
                    <span>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Pelanggan' }}</span>
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
