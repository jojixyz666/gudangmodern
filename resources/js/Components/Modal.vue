<script setup>
import { ref, watch, onMounted } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    show: { type: Boolean, default: false },
    maxWidth: { type: String, default: 'md' },
    title: { type: String, default: '' },
    variant: { type: String, default: 'default' }, // default, danger
});

const emit = defineEmits(['close']);

const maxWidthClass = {
    sm: 'sm:max-w-[400px]',
    md: 'sm:max-w-[560px]',
    lg: 'sm:max-w-[720px]',
    xl: 'sm:max-w-[900px]',
    '2xl': 'sm:max-w-[1200px]',
};
</script>

<template>
    <Teleport to="body">
        <Transition leave-active-class="duration-200">
            <div v-show="show" class="modal-overlay" scroll-region>
                <!-- Backdrop -->
                <Transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-show="show" class="fixed inset-0 bg-gray-900/45 backdrop-blur-[2px] transition-opacity" @click="emit('close')" />
                </Transition>

                <!-- Modal Content -->
                <Transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <div
                        v-show="show"
                        class="modal relative z-10 transition-all sm:w-full sm:mx-auto"
                        :class="[
                            maxWidthClass[maxWidth],
                            variant === 'danger' ? 'modal-confirm-danger' : ''
                        ]"
                    >
                        <!-- Header -->
                        <div class="modal-header">
                            <h3 class="modal-title">{{ title }}</h3>
                            <button @click="emit('close')" class="modal-close">
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="modal-body">
                            <slot />
                        </div>

                        <!-- Footer -->
                        <div v-if="$slots.footer" class="modal-footer">
                            <slot name="footer" />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
