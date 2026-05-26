<script setup>
import { usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { CheckCircle, XCircle, X } from 'lucide-vue-next';

const page = usePage();
const show = ref(false);
const message = ref('');
const type = ref('success');

const flash = computed(() => page.props.flash);

watch(flash, (val) => {
    if (val?.success) {
        message.value = val.success;
        type.value = 'success';
        show.value = true;
        setTimeout(() => show.value = false, 4000);
    }
    if (val?.error) {
        message.value = val.error;
        type.value = 'error';
        show.value = true;
        setTimeout(() => show.value = false, 5000);
    }
}, { immediate: true, deep: true });
</script>

<template>
    <div v-if="show" class="toast-container">
        <div
            class="toast"
            :class="{
                'toast-success': type === 'success',
                'toast-error': type === 'error',
            }"
        >
            <CheckCircle v-if="type === 'success'" class="h-5 w-5 text-green-600 flex-shrink-0 mt-0.5" />
            <XCircle v-else class="h-5 w-5 text-danger flex-shrink-0 mt-0.5" />
            <div class="flex-1 min-w-0">
                <p class="toast-title">{{ type === 'success' ? 'Sukses' : 'Gagal' }}</p>
                <p class="toast-message">{{ message }}</p>
            </div>
            <button @click="show = false" class="text-gray-400 hover:text-gray-600 transition-colors flex-shrink-0 cursor-pointer">
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
