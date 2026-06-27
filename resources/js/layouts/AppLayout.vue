<script setup lang="ts">
import { Toaster as Sonner } from 'vue-sonner'

import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Sonner position="top-center"/>
        <slot />
    </AppLayout>
</template>
