<script setup>
import { ref } from 'vue';
import Modal from './Modal.vue';
import { AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi Hapus' },
    message: { type: String, default: 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.' },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <Modal :show="show" @close="emit('close')" max-width="sm" :title="title" variant="danger">
        <div class="flex items-start space-x-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-danger-light flex items-center justify-center border border-danger-muted">
                <AlertTriangle class="w-5 h-5 text-danger" />
            </div>
            <p class="text-sm text-gray-700 font-medium leading-relaxed">{{ message }}</p>
        </div>

        <template #footer>
            <button
                @click="emit('close')"
                class="btn btn-outline btn-sm"
            >
                Batal
            </button>
            <button
                @click="emit('confirm')"
                :disabled="processing"
                class="btn btn-danger btn-sm"
            >
                Hapus
            </button>
        </template>
    </Modal>
</template>
