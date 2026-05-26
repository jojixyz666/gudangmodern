<script setup>
import { ref } from 'vue';
import { useForm, router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import { ArrowLeft, Plus, Edit2, Trash2, Warehouse, User, MapPin, Layers, Save, Sliders } from 'lucide-vue-next';

const props = defineProps({
    warehouse: { type: Object, required: true },
});

const showFormModal = ref(false);
const showDeleteConfirm = ref(false);
const editingLocation = ref(null);
const locationToDelete = ref(null);
const deleting = ref(false);

const form = useForm({
    zona: '',
    rak: '',
    kolom: '',
    baris: '',
    kapasitas: 0,
    is_active: true,
});

const openCreateModal = () => {
    editingLocation.value = null;
    form.reset();
    form.clearErrors();
    form.zona = '';
    form.rak = '';
    form.kolom = '';
    form.baris = '';
    form.kapasitas = 0;
    form.is_active = true;
    showFormModal.value = true;
};

const openEditModal = (loc) => {
    editingLocation.value = loc;
    form.clearErrors();
    form.zona = loc.zona;
    form.rak = loc.rak;
    form.kolom = loc.kolom;
    form.baris = loc.baris;
    form.kapasitas = loc.kapasitas || 0;
    form.is_active = !!loc.is_active;
    showFormModal.value = true;
};

const submitForm = () => {
    if (editingLocation.value) {
        form.put(route('master.locations.update', editingLocation.value.id), {
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    } else {
        form.post(route('master.warehouses.locations.store', props.warehouse.id), {
            onSuccess: () => {
                showFormModal.value = false;
                form.reset();
            }
        });
    }
};

const confirmDelete = (loc) => {
    locationToDelete.value = loc;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!locationToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.locations.destroy', locationToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            locationToDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        }
    });
};

const formatLabel = (loc) => {
    return [loc.zona, loc.rak, loc.kolom, loc.baris].filter(Boolean).join('-');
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail & Lokasi Rak Gudang</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Header/Profile Panel -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 pb-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-800 shadow-sm">
                            <Warehouse class="w-7 h-7" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-2xl font-bold text-gray-950 dark:text-white">{{ warehouse.nama }}</h1>
                                <StatusBadge :status="warehouse.is_active ? 'aktif' : 'nonaktif'" />
                            </div>
                            <div class="font-mono text-sm text-gray-500 dark:text-gray-400 mt-1">Kode Gudang: {{ warehouse.kode }}</div>
                        </div>
                    </div>

                    <Link
                        :href="route('master.warehouses.edit', warehouse.id)"
                        class="px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors flex items-center gap-2"
                    >
                        <Edit2 class="w-4 h-4" />
                        <span>Edit Gudang</span>
                    </Link>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-6 text-sm">
                    <div class="flex items-start gap-2.5">
                        <User class="w-5 h-5 text-gray-400 mt-0.5" />
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">PIC / Penanggung Jawab</div>
                            <div class="font-semibold text-gray-800 dark:text-gray-200">{{ warehouse.pic || '—' }}</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <MapPin class="w-5 h-5 text-gray-400 mt-0.5" />
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Alamat</div>
                            <div class="font-medium text-gray-800 dark:text-gray-200">{{ warehouse.alamat || '—' }}</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <Layers class="w-5 h-5 text-gray-400 mt-0.5" />
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Kapasitas Maksimal</div>
                            <div class="font-bold text-gray-800 dark:text-gray-200 font-mono">{{ warehouse.kapasitas ? `${warehouse.kapasitas.toLocaleString('id-ID')} unit` : 'Tak Terbatas' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bin Locations Panel -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Daftar Lokasi Rak (Bin Location)</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tata letak rak penyimpanan barang di dalam gudang ini.</p>
                    </div>
                    <button
                        @click="openCreateModal"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md transition-all gap-1.5"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Tambah Lokasi Rak</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Label Lokasi</th>
                                <th class="px-6 py-4">Zona</th>
                                <th class="px-6 py-4">Rak</th>
                                <th class="px-6 py-4">Kolom</th>
                                <th class="px-6 py-4">Baris</th>
                                <th class="px-6 py-4 text-center">Kapasitas Rak</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="!warehouse.locations || warehouse.locations.length === 0">
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <Sliders class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada lokasi rak</span>
                                        <span class="text-xs">Silakan tambahkan denah/lokasi rak baru untuk memudahkan putaway barang.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="loc in warehouse.locations"
                                :key="loc.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <span class="font-mono text-sm font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 px-2.5 py-1 rounded-lg border border-blue-100 dark:border-blue-900">
                                        {{ formatLabel(loc) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">{{ loc.zona }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ loc.rak }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono">{{ loc.kolom || '—' }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono">{{ loc.baris || '—' }}</td>
                                <td class="px-6 py-4 text-center font-mono font-semibold text-gray-800 dark:text-gray-200">
                                    {{ loc.kapasitas ? `${loc.kapasitas.toLocaleString('id-ID')} unit` : 'Tak Terbatas' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="loc.is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            @click="openEditModal(loc)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Edit2 class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="confirmDelete(loc)"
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
            </div>
        </div>

        <!-- Add/Edit Location Modal -->
        <Modal
            :show="showFormModal"
            :title="editingLocation ? 'Edit Lokasi Rak' : 'Tambah Lokasi Rak'"
            @close="showFormModal = false"
            max-width="md"
        >
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <!-- Zona -->
                    <div>
                        <label for="zona" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Zona <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="zona"
                            v-model="form.zona"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Contoh: A, B, BAS"
                            required
                        />
                        <p v-if="form.errors.zona" class="mt-1 text-xs text-red-500">{{ form.errors.zona }}</p>
                    </div>

                    <!-- Rak -->
                    <div>
                        <label for="rak" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor Rak <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="rak"
                            v-model="form.rak"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Contoh: 01, 02"
                            required
                        />
                        <p v-if="form.errors.rak" class="mt-1 text-xs text-red-500">{{ form.errors.rak }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <!-- Kolom -->
                    <div>
                        <label for="kolom" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Kolom</label>
                        <input
                            type="text"
                            id="kolom"
                            v-model="form.kolom"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Contoh: 01, 02"
                        />
                        <p v-if="form.errors.kolom" class="mt-1 text-xs text-red-500">{{ form.errors.kolom }}</p>
                    </div>

                    <!-- Baris -->
                    <div>
                        <label for="baris" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Baris</label>
                        <input
                            type="text"
                            id="baris"
                            v-model="form.baris"
                            class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Contoh: 01, 02"
                        />
                        <p v-if="form.errors.baris" class="mt-1 text-xs text-red-500">{{ form.errors.baris }}</p>
                    </div>
                </div>

                <!-- Kapasitas -->
                <div>
                    <label for="loc_kapasitas" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Kapasitas Rak (Unit)</label>
                    <input
                        type="number"
                        id="loc_kapasitas"
                        v-model="form.kapasitas"
                        min="0"
                        class="block w-full px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors font-mono"
                        placeholder="Isi 0 jika tidak dibatasi"
                    />
                    <p v-if="form.errors.kapasitas" class="mt-1 text-xs text-red-500">{{ form.errors.kapasitas }}</p>
                </div>

                <!-- Status Aktif -->
                <div class="flex items-center pt-2">
                    <input
                        type="checkbox"
                        id="loc_is_active"
                        v-model="form.is_active"
                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"
                    />
                    <label for="loc_is_active" class="ml-2 block text-sm font-medium text-gray-900 dark:text-gray-300">
                        Lokasi Rak Aktif (Siap ditempati barang)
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
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md transition-all gap-1.5 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ editingLocation ? 'Simpan' : 'Tambah' }}</span>
                </button>
            </template>
        </Modal>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Lokasi Rak"
            message="Apakah Anda yakin ingin menghapus lokasi rak ini? Rak yang sedang menyimpan barang aktif tidak akan dapat dihapus."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
