<script setup lang="ts">
defineProps<{
    modelValue: string;
    label: string;
    placeholder?: string;
    rows?: number;
    required?: boolean;
    error?: string;
    textareaClass?: string;
    disabled?: boolean;
}>();

defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();
</script>

<template>
    <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>
        <textarea :value="modelValue" :rows="rows ?? 4" :placeholder="placeholder" :disabled="disabled"
            @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
            class="w-full border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 resize-y focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:text-gray-400 disabled:dark:text-gray-500 disabled:cursor-not-allowed disabled:resize-none"
            :class="[
                error
                    ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500'
                    : 'border-gray-300 dark:border-gray-700',
                textareaClass,
            ]" />
        <small v-if="error" data-error="true" class="text-red-500 mt-1 block">{{ error }}</small>
    </div>
</template>