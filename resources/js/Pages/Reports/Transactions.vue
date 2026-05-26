<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    summary: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const warehouseId = ref(props.filters.warehouse_id || '');

const applyFilters = () => {
    router.get(route('reports.transactions'), {
        start_date: startDate.value,
        end_date: endDate.value,
        warehouse_id: warehouseId.value,
    }, {
        preserveState: true,
        replace: true,
    });
};

watch([startDate, endDate, warehouseId], ([newStart, newEnd, newWarehouse]) => {
    const oldStart = props.filters.start_date || '';
    const oldEnd = props.filters.end_date || '';
    const oldWarehouse = props.filters.warehouse_id || '';

    if (
        String(newStart) !== String(oldStart) ||
        String(newEnd) !== String(oldEnd) ||
        String(newWarehouse) !== String(oldWarehouse)
    ) {
        applyFilters();
    }
});

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
}).format(value || 0);
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2.5">
                <span class="w-1.5 h-5 bg-teal rounded-full"></span>
                <span class="text-lg font-bold text-gray-900 font-display leading-tight">Laporan Transaksi</span>
            </div>
        </template>

        <div class="space-y-6">
            <div class="card p-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label" for="filter_start">Tanggal Mulai</label>
                        <input id="filter_start" v-model="startDate" type="date" class="input" />
                    </div>
                    <div>
                        <label class="form-label" for="filter_end">Tanggal Akhir</label>
                        <input id="filter_end" v-model="endDate" type="date" class="input" />
                    </div>
                    <div>
                        <label class="form-label" for="filter_warehouse">Gudang</label>
                        <select id="filter_warehouse" v-model="warehouseId" class="input">
                            <option value="">Semua Gudang</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                {{ warehouse.nama }} ({{ warehouse.kode }})
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="card in summary"
                    :key="card.key"
                    class="card p-4 flex flex-col justify-between"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs text-gray-500 uppercase tracking-wider">{{ card.label }}</div>
                            <div class="text-2xl font-bold text-gray-900 mt-1">{{ card.count }}</div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-teal/10 flex items-center justify-center text-teal">
                            <i :class="`fi ${card.icon}`"></i>
                        </div>
                    </div>
                    <div v-if="card.total !== null" class="mt-3 text-sm text-gray-600">
                        Total: <span class="font-semibold">{{ formatCurrency(card.total) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
