<script setup>
import { ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { Plus, Edit2, Trash2, Ruler, Save } from 'lucide-vue-next';

const props = defineProps({
    units: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const showFormModal = ref(false);
const showDeleteConfirm = ref(false);
const editingUnit = ref(null);
const unitToDelete = ref(null);
const deleting = ref(false);

const form = useForm({
    nama: '',
    singkatan: '',
    is_active: true,
});

watch(search, (value) => {
    router.get(route('master.units.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
});

const openCreateModal = () => {
    editingUnit.value = null;
    form.reset();
    form.clearErrors();
    form.nama = '';
    form.singkatan = '';
    form.is_active = true;
    showFormModal.value = true;
};

const openEditModal = (unit) => {
    editingUnit.value = unit;
    form.clearErrors();
    form.nama = unit.nama;
    form.singkatan = unit.singkatan;
    form.is_active = !!unit.is_active;
    showFormModal.value = true;
};

const submitForm = () => {
    if (editingUnit.value) {
        form.put(route('master.units.update', editingUnit.value.id), {
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('master.units.store'), {
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    }
};

const confirmDelete = (unit) => {
    unitToDelete.value = unit;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!unitToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.units.destroy', unitToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            unitToDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Satuan Barang</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari satuan..." />
                </div>
                <button
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Satuan</span>
                </button>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Nama Satuan</th>
                                <th class="px-6 py-4">Singkatan</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="units.data.length === 0">
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <Ruler class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data satuan</span>
                                        <span class="text-xs">Silakan tambahkan satuan barang baru.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="unit in units.data"
                                :key="unit.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ unit.nama }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-mono text-sm px-2 py-1 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded">
                                        {{ unit.singkatan }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="unit.is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            @click="openEditModal(unit)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Edit2 class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="confirmDelete(unit)"
                                            class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="units.links" />
            </div>
        </div>

        <!-- Inline Add/Edit Modal -->
        <Modal
            :show="showFormModal"
            :title="editingUnit ? 'Edit Satuan' : 'Tambah Satuan'"
            @close="showFormModal = false"
            max-width="md"
        >
            <form @submit.prevent="submitForm" class="space-y-4">
                <!-- Nama Satuan -->
                <div>
                    <label for="nama" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Satuan <span class="text-red-500">*</span></label>
                    <input
                        type="text"
                        id="nama"
                        v-model="form.nama"
                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        placeholder="Contoh: Pieces, Kilogram, Liter"
                        required
                    />
                    <p v-if="form.errors.nama" class="mt-1 text-xs text-red-500">{{ form.errors.nama }}</p>
                </div>

                <!-- Singkatan -->
                <div>
                    <label for="singkatan" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Singkatan <span class="text-red-500">*</span></label>
                    <input
                        type="text"
                        id="singkatan"
                        v-model="form.singkatan"
                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        placeholder="Contoh: pcs, kg, ltr"
                        required
                    />
                    <p v-if="form.errors.singkatan" class="mt-1 text-xs text-red-500">{{ form.errors.singkatan }}</p>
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
                        Satuan Aktif
                    </label>
                </div>
            </form>

            <template #footer>
                <button
                    @click="showFormModal = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Batal
                </button>
                <button
                    @click="submitForm"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-1.5 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ editingUnit ? 'Simpan' : 'Tambah' }}</span>
                </button>
            </template>
        </Modal>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Satuan"
            message="Apakah Anda yakin ingin menghapus satuan ini? Data satuan yang terhubung dengan barang tidak akan dapat dihapus."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
