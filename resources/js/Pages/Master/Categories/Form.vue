<script setup>
import { computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save } from 'lucide-vue-next';

const props = defineProps({
    category: { type: Object, default: null },
    parents: { type: Array, required: true },
});

const isEdit = computed(() => !!props.category);

const form = useForm({
    nama: props.category?.nama || '',
    deskripsi: props.category?.deskripsi || '',
    parent_id: props.category?.parent_id || '',
    is_active: props.category ? !!props.category.is_active : true,
});

const submit = () => {
    if (isEdit.value) {
        form.put(route('master.categories.update', props.category.id));
    } else {
        form.post(route('master.categories.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('master.categories.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Kategori' : 'Tambah Kategori' }}
                </span>
            </div>
        </template>

        <div class="max-w-2xl">
            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Nama Kategori -->
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nama Kategori <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="nama"
                            v-model="form.nama"
                            class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Contoh: Elektronik, Pakaian, Bahan Baku"
                            required
                        />
                        <p v-if="form.errors.nama" class="mt-2 text-xs text-red-500">{{ form.errors.nama }}</p>
                    </div>

                    <!-- Parent Kategori -->
                    <div>
                        <label for="parent_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Parent Kategori</label>
                        <select
                            id="parent_id"
                            v-model="form.parent_id"
                            class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        >
                            <option value="">— Jadikan Kategori Utama —</option>
                            <option v-for="parent in parents" :key="parent.id" :value="parent.id">
                                {{ parent.nama }}
                            </option>
                        </select>
                        <p v-if="form.errors.parent_id" class="mt-2 text-xs text-red-500">{{ form.errors.parent_id }}</p>
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <label for="deskripsi" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Deskripsi</label>
                        <textarea
                            id="deskripsi"
                            v-model="form.deskripsi"
                            rows="4"
                            class="block w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Deskripsi singkat mengenai kategori barang ini..."
                        ></textarea>
                        <p v-if="form.errors.deskripsi" class="mt-2 text-xs text-red-500">{{ form.errors.deskripsi }}</p>
                    </div>

                    <!-- Status Aktif -->
                    <div class="flex items-center">
                        <input
                            type="checkbox"
                            id="is_active"
                            v-model="form.is_active"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"
                        />
                        <label for="is_active" class="ml-2 block text-sm font-medium text-gray-900 dark:text-gray-300">
                            Kategori Aktif (Dapat dipilih saat membuat barang baru)
                        </label>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/30 border-t border-gray-200 dark:border-gray-700 flex justify-end space-x-3">
                    <Link
                        :href="route('master.categories.index')"
                        class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                    >
                        <Save class="w-4 h-4" />
                        <span>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
