<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    links: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <nav v-if="links.length > 3" class="pagination">
        <div class="pagination-info hidden sm:block">
            Navigasi Halaman
        </div>
        <div class="pagination-controls">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="page-btn"
                    :class="{ 'active': link.active }"
                    v-html="link.label"
                    preserve-scroll
                />
                <button
                    v-else
                    disabled
                    class="page-btn"
                    v-html="link.label"
                />
            </template>
        </div>
    </nav>
</template>
