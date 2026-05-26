<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ArrowLeft, Edit2, Package, Tag, Ruler, CircleDollarSign, Scale, Box, Warehouse } from 'lucide-vue-next';

const props = defineProps({
    item: { type: Object, required: true },
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};

const totalStock = props.item.stocks ? props.item.stocks.reduce((acc, stock) => acc + parseFloat(stock.qty || 0), 0) : 0;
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
                <span class="text-xl font-semibold text-gray-800 dark:text-white leading-tight">Detail Barang</span>
            </div>
        </template>

        <div class="space-y-6 max-w-5xl">
            <!-- Header Card -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center space-x-4">
                    <div class="w-16 h-16 rounded-2xl bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center border border-blue-100 dark:border-blue-800 overflow-hidden text-blue-600 dark:text-blue-400">
                        <img v-if="item.foto" :src="item.foto" class="w-full h-full object-cover" />
                        <Package v-else class="w-8 h-8" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-2xl font-bold text-gray-950 dark:text-white">{{ item.nama }}</h1>
                            <StatusBadge :status="item.is_active ? 'aktif' : 'nonaktif'" />
                        </div>
                        <div class="font-mono text-sm text-gray-500 dark:text-gray-400 mt-1">{{ item.kode }}</div>
                    </div>
                </div>

                <Link
                    :href="route('master.items.edit', item.id)"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-all duration-200 gap-2"
                >
                    <Edit2 class="w-4 h-4" />
                    <span>Edit Barang</span>
                </Link>
            </div>

            <!-- Details and Specifications Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Specifications Card -->
                <div class="md:col-span-2 space-y-6">
                    <!-- General Details -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2 border-b border-gray-100 dark:border-gray-700 pb-3">
                            <Package class="w-5 h-5 text-blue-500" />
                            <span>Informasi Produk</span>
                        </h2>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Kategori</dt>
                                <dd class="text-sm font-medium text-gray-800 dark:text-gray-200 flex items-center gap-2">
                                    <Tag class="w-4 h-4 text-gray-400" />
                                    <span>{{ item.category?.nama || '—' }}</span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Satuan</dt>
                                <dd class="text-sm font-medium text-gray-800 dark:text-gray-200 flex items-center gap-2">
                                    <Ruler class="w-4 h-4 text-gray-400" />
                                    <span>{{ item.unit?.nama }} ({{ item.unit?.singkatan }})</span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Harga Beli</dt>
                                <dd class="text-sm font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 font-mono">
                                    <CircleDollarSign class="w-4 h-4 text-gray-400" />
                                    <span>{{ formatCurrency(item.harga_beli) }}</span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Harga Jual</dt>
                                <dd class="text-sm font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-2 font-mono">
                                    <CircleDollarSign class="w-4 h-4 text-gray-400" />
                                    <span>{{ formatCurrency(item.harga_jual) }}</span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Berat</dt>
                                <dd class="text-sm font-medium text-gray-800 dark:text-gray-200 flex items-center gap-2 font-mono">
                                    <Scale class="w-4 h-4 text-gray-400" />
                                    <span>{{ item.berat ? `${item.berat} kg` : '—' }}</span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">Dimensi</dt>
                                <dd class="text-sm font-medium text-gray-800 dark:text-gray-200 flex items-center gap-2 font-mono">
                                    <Box class="w-4 h-4 text-gray-400" />
                                    <span>{{ item.dimensi || '—' }}</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-6">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">Deskripsi</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed bg-gray-50 dark:bg-gray-700/30 p-4 rounded-xl">
                                {{ item.deskripsi || 'Tidak ada deskripsi barang.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Stock Summary Sidebar -->
                <div class="space-y-6">
                    <!-- Inventory Management -->
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-6">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2 border-b border-gray-100 dark:border-gray-700 pb-3">
                            <Warehouse class="w-5 h-5 text-blue-500" />
                            <span>Stok Gudang</span>
                        </h2>

                        <!-- Overall Stats -->
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-100 dark:border-blue-900/50 flex justify-between items-center">
                            <div>
                                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Total Stok Tersedia</div>
                                <div class="text-3xl font-bold text-blue-950 dark:text-white mt-1">{{ totalStock }} <span class="text-sm font-medium">{{ item.unit?.singkatan }}</span></div>
                            </div>
                            <Package class="w-10 h-10 text-blue-500 opacity-20" />
                        </div>

                        <!-- Limit Alert Check -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 dark:bg-gray-700/30 p-3 rounded-xl border border-gray-200 dark:border-gray-700">
                                <span class="block text-[10px] font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Batas Stok Min</span>
                                <span class="text-lg font-bold text-gray-800 dark:text-white font-mono">{{ item.stok_minimum ?? 0 }}</span>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700/30 p-3 rounded-xl border border-gray-200 dark:border-gray-700">
                                <span class="block text-[10px] font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Batas Stok Max</span>
                                <span class="text-lg font-bold text-gray-800 dark:text-white font-mono">{{ item.stok_maximum ?? 0 }}</span>
                            </div>
                        </div>

                        <!-- Stock Per Warehouse Detail -->
                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Rincian Per Gudang</h3>

                            <div v-if="!item.stocks || item.stocks.length === 0" class="text-center py-6 text-sm text-gray-500 dark:text-gray-400">
                                Belum ada pencatatan stok di gudang manapun.
                            </div>

                            <div v-else class="space-y-2 max-h-48 overflow-y-auto pr-1">
                                <div
                                    v-for="stk in item.stocks"
                                    :key="stk.id"
                                    class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/20 rounded-xl border border-gray-150 dark:border-gray-700"
                                >
                                    <div>
                                        <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ stk.warehouse?.nama }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">Kode: {{ stk.warehouse?.kode }}</div>
                                    </div>
                                    <div class="text-sm font-bold text-gray-800 dark:text-white font-mono">
                                        {{ stk.qty }} {{ item.unit?.singkatan }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
