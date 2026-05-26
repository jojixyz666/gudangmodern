<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Save, ClipboardCheck, Info } from 'lucide-vue-next';

const props = defineProps({
    warehouses: { type: Array, required: true },
});

const form = useForm({
    warehouse_id: '',
    metode: 'full',
    tanggal_mulai: new Date().toISOString().substr(0, 10),
});

const submit = () => {
    form.post(route('transactions.stock-takes.store'));
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link
                    :href="route('transactions.stock-takes.index')"
                    class="p-1.5 text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Inisiasi Stok Opname</span>
            </div>
        </template>

        <div class="max-w-xl mx-auto">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2 border-b border-gray-150 dark:border-gray-700 pb-3">
                        <ClipboardCheck class="w-5 h-5 text-blue-600" />
                        <span>Sesi Stok Opname Baru</span>
                    </h3>

                    <!-- Warehouse Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Gudang yang Diaudit
                        </label>
                        <select
                            v-model="form.warehouse_id"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                            required
                        >
                            <option value="" disabled>Pilih Gudang</option>
                            <option
                                v-for="wh in warehouses"
                                :key="wh.id"
                                :value="wh.id"
                            >
                                {{ wh.kode }} - {{ wh.nama }}
                            </option>
                        </select>
                        <span v-if="form.errors.warehouse_id" class="text-xs text-red-500 mt-1 block">
                            {{ form.errors.warehouse_id }}
                        </span>
                    </div>

                    <!-- Audit Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Metode Stok Opname
                        </label>
                        <div class="grid grid-cols-2 gap-4">
                            <!-- Full Count Option -->
                            <label
                                class="flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all duration-150 bg-gray-50/30 dark:bg-gray-700/10 hover:bg-gray-50 dark:hover:bg-gray-700/20"
                                :class="form.metode === 'full' ? 'border-blue-600 text-blue-600 dark:border-blue-500 dark:text-blue-400 font-bold' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300'"
                            >
                                <input
                                    type="radio"
                                    value="full"
                                    v-model="form.metode"
                                    class="sr-only"
                                />
                                <span class="text-sm">Full Opname</span>
                                <span class="text-xs font-normal text-gray-400 mt-1">Audit seluruh stok aktif sekaligus.</span>
                            </label>

                            <!-- Cycle Count Option -->
                            <label
                                class="flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all duration-150 bg-gray-50/30 dark:bg-gray-700/10 hover:bg-gray-50 dark:hover:bg-gray-700/20"
                                :class="form.metode === 'cycle_count' ? 'border-blue-600 text-blue-600 dark:border-blue-500 dark:text-blue-400 font-bold' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300'"
                            >
                                <input
                                    type="radio"
                                    value="cycle_count"
                                    v-model="form.metode"
                                    class="sr-only"
                                />
                                <span class="text-sm">Cycle Count</span>
                                <span class="text-xs font-normal text-gray-400 mt-1">Pilih barang tertentu saja secara manual.</span>
                            </label>
                        </div>
                        <span v-if="form.errors.metode" class="text-xs text-red-500 mt-1 block">
                            {{ form.errors.metode }}
                        </span>
                    </div>

                    <!-- Start Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Tanggal Mulai Audit
                        </label>
                        <input
                            type="date"
                            v-model="form.tanggal_mulai"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-650 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors"
                            required
                        />
                        <span v-if="form.errors.tanggal_mulai" class="text-xs text-red-500 mt-1 block">
                            {{ form.errors.tanggal_mulai }}
                        </span>
                    </div>

                    <!-- Information Alert -->
                    <div class="flex items-start gap-2.5 p-4 bg-blue-50 dark:bg-blue-950/20 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800/30 rounded-xl text-xs">
                        <Info class="w-4 h-4 flex-shrink-0 mt-0.5" />
                        <div>
                            <span class="font-bold">Informasi:</span>
                            <p class="mt-0.5">Setelah diinisiasi, sistem akan membekukan data book stock awal (qty sistem) per barang. Direkomendasikan melakukan stok opname di luar jam sibuk transaksi.</p>
                        </div>
                    </div>
                </div>

                <!-- Action buttons -->
                <div class="flex items-center justify-end gap-3 bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <Link
                        :href="route('transactions.stock-takes.index')"
                        class="px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700/50 rounded-xl transition-colors"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 gap-2 disabled:opacity-50"
                    >
                        <Save class="w-4 h-4" />
                        <span>Inisiasi Sesi</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
