<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { usePage } from '@inertiajs/vue3'

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};
const page = usePage()
const assetUrl = page.props.assetUrl
defineProps<Props>();
</script>

<template>
    <img :src="`${assetUrl}/images/small-com-logo.png`" alt="Logo" class="w-12 h-12 object-contain" />
</template>
