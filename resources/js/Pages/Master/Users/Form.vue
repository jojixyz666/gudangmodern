<script setup>
import { computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, Shield, User, Lock, Mail, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    user: { type: Object, default: null },
    roles: { type: Array, required: true },
});

const isEdit = computed(() => !!props.user);

const form = useForm({
    name: props.user?.name || '',
    email: props.user?.email || '',
    password: '',
    password_confirmation: '',
    is_active: props.user ? !!props.user.is_active : true,
    roles: props.user?.roles_array || [],
});

const roleDetails = {
    super_admin: {
        label: 'Super Admin',
        desc: 'Akses penuh tanpa batas ke semua modul, konfigurasi sistem, dan manajemen pengguna.',
        color: 'border-red-200 bg-red-50/30 text-red-700 dark:border-red-900/50 dark:bg-red-950/10 dark:text-red-400',
        badge: 'bg-red-100 dark:bg-red-950 text-red-700 dark:text-red-400'
    },
    admin: {
        label: 'Administrator',
        desc: 'Mengelola data master, operasional gudang harian, transaksi, dan laporan.',
        color: 'border-blue-200 bg-blue-50/30 text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/10 dark:text-blue-400',
        badge: 'bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-400'
    },
    manager: {
        label: 'Manager',
        desc: 'Otorisasi transaksi penting, memantau pergerakan stok, dan melihat laporan performa.',
        color: 'border-purple-200 bg-purple-50/30 text-purple-700 dark:border-purple-900/50 dark:bg-purple-950/10 dark:text-purple-400',
        badge: 'bg-purple-100 dark:bg-purple-950 text-purple-700 dark:text-purple-400'
    },
    staff_penerimaan: {
        label: 'Staff Penerimaan',
        desc: 'Khusus mengelola dokumen Purchase Order (PO) dan modul Penerimaan Barang (GR).',
        color: 'border-amber-200 bg-amber-50/30 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/10 dark:text-amber-400',
        badge: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-400'
    },
    staff_pengiriman: {
        label: 'Staff Pengiriman',
        desc: 'Khusus mengelola modul Sales Order (SO), Picking List, dan Delivery Order (DO).',
        color: 'border-amber-200 bg-amber-50/30 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/10 dark:text-amber-400',
        badge: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-400'
    },
    staff_stok: {
        label: 'Staff Stok & Opname',
        desc: 'Khusus mengelola perpindahan barang antar-rak, transfer stok antar-gudang, dan stok opname.',
        color: 'border-amber-200 bg-amber-50/30 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/10 dark:text-amber-400',
        badge: 'bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-400'
    },
    viewer: {
        label: 'Viewer (Read-Only)',
        desc: 'Akses lihat data (read-only) untuk seluruh menu laporan dan data master tanpa kemampuan mengubah.',
        color: 'border-gray-200 bg-gray-50/30 text-gray-750 dark:border-gray-700 dark:bg-gray-800/10 dark:text-gray-400',
        badge: 'bg-gray-150 dark:bg-gray-800 text-gray-700 dark:text-gray-400'
    }
};

const getRoleDisplay = (name) => {
    return roleDetails[name] || {
        label: name.replace('_', ' ').toUpperCase(),
        desc: 'Akses kustom untuk modul terpilih.',
        color: 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400',
        badge: 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-400'
    };
};

const toggleRole = (roleName) => {
    const index = form.roles.indexOf(roleName);
    if (index === -1) {
        form.roles.push(roleName);
    } else {
        form.roles.splice(index, 1);
    }
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('master.users.update', props.user.id));
    } else {
        form.post(route('master.users.store'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('master.users.index')"
                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">
                    {{ isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
                </span>
            </div>
        </template>

        <div class="max-w-4xl">
            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6 sm:p-8 space-y-8">
                    <!-- Section 1: Profil Pengguna -->
                    <div class="space-y-5">
                        <h3 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider border-b border-gray-100 dark:border-gray-750 pb-2 flex items-center gap-2">
                            <User class="w-4 h-4 text-blue-500" />
                            <span>Profil Pengguna</span>
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Nama Lengkap -->
                            <div>
                                <label for="name" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 dark:text-gray-500 pointer-events-none">
                                        <User class="w-4 h-4" />
                                    </span>
                                    <input
                                        type="text"
                                        id="name"
                                        v-model="form.name"
                                        class="block w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-650 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors placeholder-gray-400 dark:placeholder-gray-600"
                                        placeholder="Contoh: John Doe"
                                        required
                                    />
                                </div>
                                <p v-if="form.errors.name" class="mt-2 text-xs text-red-500">{{ form.errors.name }}</p>
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">Alamat Email <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 dark:text-gray-500 pointer-events-none">
                                        <Mail class="w-4 h-4" />
                                    </span>
                                    <input
                                        type="email"
                                        id="email"
                                        v-model="form.email"
                                        class="block w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-650 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors placeholder-gray-400 dark:placeholder-gray-600"
                                        placeholder="johndoe@gudangmodern.com"
                                        required
                                    />
                                </div>
                                <p v-if="form.errors.email" class="mt-2 text-xs text-red-500">{{ form.errors.email }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Keamanan / Password -->
                    <div class="space-y-5">
                        <h3 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider border-b border-gray-100 dark:border-gray-750 pb-2 flex items-center gap-2">
                            <Lock class="w-4 h-4 text-blue-500" />
                            <span>Kata Sandi & Akses</span>
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Password -->
                            <div>
                                <label for="password" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">
                                    Kata Sandi 
                                    <span v-if="!isEdit" class="text-red-500">*</span>
                                    <span v-else class="text-[10px] text-gray-400 normal-case font-medium ml-1">(Opsional jika tidak diganti)</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 dark:text-gray-500 pointer-events-none">
                                        <Lock class="w-4 h-4" />
                                    </span>
                                    <input
                                        type="password"
                                        id="password"
                                        v-model="form.password"
                                        class="block w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-650 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors placeholder-gray-400 dark:placeholder-gray-600"
                                        placeholder="Minimal 8 karakter"
                                        :required="!isEdit"
                                    />
                                </div>
                                <p v-if="form.errors.password" class="mt-2 text-xs text-red-500">{{ form.errors.password }}</p>
                            </div>

                            <!-- Confirm Password -->
                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">Konfirmasi Kata Sandi <span v-if="!isEdit" class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 dark:text-gray-500 pointer-events-none">
                                        <Lock class="w-4 h-4" />
                                    </span>
                                    <input
                                        type="password"
                                        id="password_confirmation"
                                        v-model="form.password_confirmation"
                                        class="block w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-650 rounded-xl bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-gray-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors placeholder-gray-400 dark:placeholder-gray-600"
                                        placeholder="Ulangi kata sandi"
                                        :required="!isEdit"
                                    />
                                </div>
                                <p v-if="form.errors.password_confirmation" class="mt-2 text-xs text-red-500">{{ form.errors.password_confirmation }}</p>
                            </div>
                        </div>

                        <!-- Status Aktif Switch / Checkbox Modern -->
                        <div class="pt-2">
                            <div class="flex items-start gap-3 bg-gray-50/50 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-150 dark:border-gray-750">
                                <input
                                    type="checkbox"
                                    id="is_active"
                                    v-model="form.is_active"
                                    class="h-4.5 w-4.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-650 dark:bg-gray-800 cursor-pointer mt-0.5"
                                />
                                <div>
                                    <label for="is_active" class="block text-sm font-bold text-gray-900 dark:text-white cursor-pointer select-none">
                                        Status Akun Aktif
                                    </label>
                                    <span class="text-xs text-gray-500 dark:text-gray-450 leading-relaxed block mt-0.5">
                                        Akun yang aktif dapat melakukan login dan transaksi di dalam sistem sesuai hak aksesnya. Jika dinonaktifkan, user tidak akan bisa login ke dalam platform.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Pilih Peran (Roles) - Grid Checkbox Card Modern -->
                    <div class="space-y-5">
                        <div>
                            <h3 class="text-sm font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider border-b border-gray-100 dark:border-gray-750 pb-2 flex items-center gap-2">
                                <Shield class="w-4 h-4 text-blue-500" />
                                <span>Peran Pengguna (Roles)</span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-450 mt-1.5 leading-relaxed">
                                Pilih satu atau beberapa peran (*multi-role*) untuk pengguna ini. Sistem akan menggabungkan seluruh hak akses dari peran-peran yang dicentang.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                v-for="role in roles"
                                :key="role.id"
                                @click="toggleRole(role.name)"
                                class="p-4 rounded-2xl border cursor-pointer select-none flex items-start gap-3.5 transition-all duration-200 hover:shadow-md"
                                :class="[
                                    form.roles.includes(role.name)
                                        ? 'border-blue-500 ring-2 ring-blue-500/20 dark:border-blue-400 dark:ring-blue-400/20 bg-blue-50/10 dark:bg-blue-950/5'
                                        : 'border-gray-200 dark:border-gray-700 bg-white hover:border-gray-300 dark:bg-gray-800 dark:hover:border-gray-650'
                                ]"
                            >
                                <div class="flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <div 
                                        class="w-5 h-5 rounded border flex items-center justify-center transition-colors"
                                        :class="[
                                            form.roles.includes(role.name)
                                                ? 'bg-blue-600 border-blue-600 text-white dark:bg-blue-500 dark:border-blue-500'
                                                : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-transparent'
                                        ]"
                                    >
                                        <CheckCircle2 class="w-3.5 h-3.5 fill-current" />
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-bold text-sm text-gray-900 dark:text-white leading-tight">
                                            {{ getRoleDisplay(role.name).label }}
                                        </span>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider font-mono" :class="getRoleDisplay(role.name).badge">
                                            {{ role.name }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-450 leading-relaxed font-medium">
                                        {{ getRoleDisplay(role.name).desc }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <p v-if="form.errors.roles" class="text-xs text-red-500 mt-2">{{ form.errors.roles }}</p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-750/30 border-t border-gray-200 dark:border-gray-700 flex justify-end space-x-3">
                    <Link
                        :href="route('master.users.index')"
                        class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-650 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                    >
                        <Save class="w-4 h-4" />
                        <span>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
