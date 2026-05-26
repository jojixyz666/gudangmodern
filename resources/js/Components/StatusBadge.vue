<script setup>
const props = defineProps({
    status: { type: String, required: true },
});

const statusMap = {
    draft: { bg: '#F3F4F6', text: '#4B5563', border: '#E5E7EB' },
    aktif: { bg: '#DCFCE7', text: '#15803D', border: '#BBF7D0' },
    nonaktif: { bg: '#FFF0F0', text: '#FF0000', border: '#FFCCCC' },
    menunggu_approval: { bg: '#FEF3C7', text: '#92400E', border: '#FDE68A' },
    disetujui: { bg: '#DFF1F1', text: '#2E6B75', border: '#BBD5DA' },
    diproses: { bg: '#FEF9C3', text: '#854D0E', border: '#FDE047' },
    dalam_perjalanan: { bg: '#DBEAFE', text: '#1E40AF', border: '#BFDBFE' },
    dikirim: { bg: '#DBEAFE', text: '#1E40AF', border: '#BFDBFE' },
    selesai: { bg: '#DCFCE7', text: '#15803D', border: '#BBF7D0' },
    diterima: { bg: '#DCFCE7', text: '#15803D', border: '#BBF7D0' },
    dikonfirmasi: { bg: '#DCFCE7', text: '#15803D', border: '#BBF7D0' },
    dibatalkan: { bg: '#FFF0F0', text: '#FF0000', border: '#FFCCCC' },
    sebagian_diterima: { bg: '#EDE9FE', text: '#6D28D9', border: '#DDD6FE' },
    berlangsung: { bg: '#FEF9C3', text: '#854D0E', border: '#FDE047' },
    retail: { bg: '#E0F2FE', text: '#0369A1', border: '#BAE6FD' },
    grosir: { bg: '#EEF2F6', text: '#3B82F6', border: '#E2E8F0' },
    distributor: { bg: '#F5F3FF', text: '#6D28D9', border: '#DDD6FE' },
};

const label = (s) => s.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
</script>

<template>
    <span
        class="badge"
        :style="{
            backgroundColor: (statusMap[status] || statusMap.draft).bg,
            color: (statusMap[status] || statusMap.draft).text,
            borderColor: (statusMap[status] || statusMap.draft).border,
        }"
    >
        {{ label(status) }}
    </span>
</template>
