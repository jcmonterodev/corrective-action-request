<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    show: boolean;
    title: string;
    message: string;
    name?: string;
    processing?: boolean;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: 'destructive' | 'warning' | 'success' | 'default';
}>();

const emit = defineEmits<{
    (e: 'cancel'): void;
    (e: 'confirm'): void;
    (e: 'update:show', value: boolean): void;
}>();

const cancel = () => emit('cancel');
const confirm = () => emit('confirm');

const onOpenChange = (val: boolean) => emit('update:show', val);

const confirmClass = computed(() => ({
    destructive: 'bg-red-600 hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-700 focus:ring-red-600',
    warning:     'bg-amber-500 hover:bg-amber-600 dark:bg-amber-500 dark:hover:bg-amber-600 focus:ring-amber-500',
    success:     'bg-green-600 hover:bg-green-700 dark:bg-green-600 dark:hover:bg-green-700 focus:ring-green-600',
    default:     '',
}[props.variant ?? 'default']));

const confirmText = computed(() =>
    props.processing
        ? (props.variant === 'destructive' ? 'Deleting...' : 'Processing...')
        : (props.confirmLabel ?? 'Confirm')
);
</script>

<template>
    <AlertDialog :open="props.show" @openChange="onOpenChange">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ props.title }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{ props.message }}
                    <span v-if="props.name" class="font-bold text-black dark:text-white"> {{ props.name }}</span>
                </AlertDialogDescription>
            </AlertDialogHeader>

            <AlertDialogFooter>
                <AlertDialogCancel @click="cancel">
                    {{ props.cancelLabel ?? 'Cancel' }}
                </AlertDialogCancel>
                <AlertDialogAction @click="confirm" :disabled="props.processing" :class="confirmClass">
                    <Spinner v-if="props.processing" class="animate-spin" />
                    <span>{{ confirmText }}</span>
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>