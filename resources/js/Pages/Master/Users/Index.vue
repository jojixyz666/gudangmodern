<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchInput from '@/Components/SearchInput.vue';
import DeleteConfirmation from '@/Components/DeleteConfirmation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Plus, Edit2, Trash2, UserPlus, Shield, Calendar, Mail } from 'lucide-vue-next';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search || '');
const showDeleteConfirm = ref(false);
const userToDelete = ref(null);
const deleting = ref(false);

watch(search, (value) => {
    router.get(route('master.users.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
});

const confirmDelete = (user) => {
    userToDelete.value = user;
    showDeleteConfirm.value = true;
};

const handleDelete = () => {
    if (!userToDelete.value) return;
    deleting.value = true;
    router.delete(route('master.users.destroy', userToDelete.value.id), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            userToDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        }
    });
};

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

// Formatter for role styling in badge
const getRoleBadgeClass = (roleName) => {
    switch (roleName) {
        case 'super_admin':
            return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50';
        case 'admin':
            return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/30 dark:text-blue-400 dark:border-blue-900/50';
        case 'manager':
            return 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/30 dark:text-purple-400 dark:border-purple-900/50';
        case 'staff_penerimaan':
        case 'staff_pengiriman':
        case 'staff_stok':
            return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/30 dark:text-amber-400 dark:border-amber-900/50';
        default:
            return 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
    }
};

const getRoleDisplayName = (roleName) => {
    return roleName.replace('_', ' ').toUpperCase();
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Kelola Pengguna</span>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Top Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="w-full sm:max-w-xs">
                    <SearchInput v-model="search" placeholder="Cari pengguna (nama atau email)..." />
                </div>
                <Link
                    :href="route('master.users.create')"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Pengguna</span>
                </Link>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-4">Pengguna</th>
                                <th class="px-6 py-4">Daftar Peran (Roles)</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4">Terdaftar Sejak</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <UserPlus class="w-8 h-8 text-gray-300" />
                                        <span class="font-medium">Tidak ada data pengguna</span>
                                        <span class="text-xs">Silakan tambahkan pengguna baru dengan menekan tombol di atas.</span>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-blue-50 border border-blue-200 flex items-center justify-center text-sm font-bold text-blue-700 dark:bg-blue-950/30 dark:border-blue-900/50 dark:text-blue-400 flex-shrink-0">
                                            {{ user.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                                <span>{{ user.name }}</span>
                                                <span v-if="user.id === $page.props.auth.user?.id" class="text-[10px] bg-teal-50 text-teal-700 border border-teal-200 px-1.5 py-0.5 rounded-full dark:bg-teal-950/30 dark:text-teal-400 dark:border-teal-900/50 font-bold uppercase tracking-wider">Anda</span>
                                            </div>
                                            <div class="text-xs text-gray-400 dark:text-gray-500 flex items-center gap-1 font-mono">
                                                <Mail class="w-3 h-3 text-gray-300 dark:text-gray-600" />
                                                <span>{{ user.email }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-if="user.roles.length === 0" class="text-xs text-gray-400 dark:text-gray-500 italic">
                                            Tidak ada peran
                                        </span>
                                        <span
                                            v-for="role in user.roles"
                                            :key="role.id"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border font-mono tracking-wide"
                                            :class="getRoleBadgeClass(role.name)"
                                        >
                                            <Shield class="w-2.5 h-2.5 mr-1" />
                                            {{ getRoleDisplayName(role.name) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <StatusBadge :status="user.is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-450 font-mono">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-gray-450 dark:text-gray-550" />
                                        <span>{{ formatDate(user.created_at) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('master.users.edit', user.id)"
                                            class="p-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                        >
                                            <Edit2 class="w-4 h-4" />
                                        </Link>
                                        <button
                                            @click="confirmDelete(user)"
                                            class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                            :disabled="user.id === $page.props.auth.user?.id"
                                            :class="user.id === $page.props.auth.user?.id ? 'opacity-40 cursor-not-allowed' : ''"
                                            :title="user.id === $page.props.auth.user?.id ? 'Tidak dapat menghapus akun sendiri' : 'Hapus Pengguna'"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="users.links" />
            </div>
        </div>

        <DeleteConfirmation
            :show="showDeleteConfirm"
            :processing="deleting"
            title="Hapus Pengguna"
            message="Apakah Anda yakin ingin menghapus pengguna ini secara permanen? Seluruh data akses dan riwayat aktivitas user ini akan dicabut."
            @close="showDeleteConfirm = false"
            @confirm="handleDelete"
        />
    </AuthenticatedLayout>
</template>
