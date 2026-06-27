<script setup lang="ts">
defineProps<{
    title: string;
}>();
</script>

<template>
    <div>
        <div class="flex items-center gap-3 mb-5">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 whitespace-nowrap">
                {{ title }}
            </h2>
            <div class="flex-1 h-px bg-gray-200 dark:bg-gray-700"></div>
        </div>
        <slot />
    </div>
</template>