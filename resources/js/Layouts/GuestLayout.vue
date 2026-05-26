<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-surface">
        <div>
            <Link href="/">
                <div class="w-16 h-16 bg-surface-tint border border-teal-muted rounded-xl flex items-center justify-center shadow-sm transform transition hover:scale-105 duration-150">
                    <span class="text-teal-dark text-2xl font-bold font-display">GM</span>
                </div>
            </Link>
        </div>

        <div class="w-full sm:max-w-md mt-6 px-8 py-8 bg-white shadow-card overflow-hidden sm:rounded-modal border border-gray-200">
            <slot />
        </div>
    </div>
</template>
