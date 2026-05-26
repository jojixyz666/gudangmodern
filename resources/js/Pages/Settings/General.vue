<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    settings: { type: Object, required: true },
    timezones: { type: Array, required: true },
    currencies: { type: Array, required: true },
});

const form = useForm({
    company_name: props.settings.company_name || '',
    timezone: props.settings.timezone || '',
    currency: props.settings.currency || 'IDR',
    low_stock_threshold: props.settings.low_stock_threshold ?? 0,
});

const submit = () => {
    form.post(route('settings.general.update'));
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2.5">
                <span class="w-1.5 h-5 bg-teal rounded-full"></span>
                <span class="text-lg font-bold text-gray-900 font-display leading-tight">Pengaturan Sistem</span>
            </div>
        </template>

        <div class="space-y-6 max-w-3xl">
            <form class="card p-6 space-y-5" @submit.prevent="submit">
                <div>
                    <label class="form-label" for="company_name">Nama Perusahaan</label>
                    <input
                        id="company_name"
                        v-model="form.company_name"
                        type="text"
                        class="input"
                        placeholder="PT Gudang Modern"
                    />
                    <div v-if="form.errors.company_name" class="text-xs text-red-600 mt-1">
                        {{ form.errors.company_name }}
                    </div>
                </div>

                <div>
                    <label class="form-label" for="timezone">Zona Waktu</label>
                    <select id="timezone" v-model="form.timezone" class="input">
                        <option v-for="tz in timezones" :key="tz" :value="tz">{{ tz }}</option>
                    </select>
                    <div v-if="form.errors.timezone" class="text-xs text-red-600 mt-1">
                        {{ form.errors.timezone }}
                    </div>
                </div>

                <div>
                    <label class="form-label" for="currency">Mata Uang</label>
                    <select id="currency" v-model="form.currency" class="input">
                        <option v-for="currency in currencies" :key="currency.code" :value="currency.code">
                            {{ currency.label }}
                        </option>
                    </select>
                    <div v-if="form.errors.currency" class="text-xs text-red-600 mt-1">
                        {{ form.errors.currency }}
                    </div>
                </div>

                <div>
                    <label class="form-label" for="low_stock_threshold">Ambang Stok Minimum</label>
                    <input
                        id="low_stock_threshold"
                        v-model.number="form.low_stock_threshold"
                        type="number"
                        min="0"
                        class="input"
                    />
                    <div v-if="form.errors.low_stock_threshold" class="text-xs text-red-600 mt-1">
                        {{ form.errors.low_stock_threshold }}
                    </div>
                </div>

                <div class="flex items-center justify-end">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
