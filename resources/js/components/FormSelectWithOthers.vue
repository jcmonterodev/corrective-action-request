<script setup lang="ts">
import { ref, watch } from 'vue';

import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface SelectOption {
    label: string;
    value: string | number;
    source?: string;
    [key: string]: any;
}

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        placeholder?: string;
        label?: string;
        error?: string;
        disabled?: boolean;
        options?: SelectOption[];
    }>(),
    {
        options: () => [],
    }
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number | null): void;
    (e: 'select', option: SelectOption | undefined): void;
    (e: 'update:source', source: string | null): void;
}>();

const localValue = ref<string | number | null>(props.modelValue ?? null);

watch(
    () => props.modelValue,
    (v) => {
        localValue.value = v ?? null;
    }
);

watch(localValue, (v) => {
    emit('update:modelValue', v);
    const selected = props.options.find((o) => o.value === v);
    emit('select', selected);
    emit('update:source', selected?.source ?? null);
});
</script>

<template>
    <div class="mt-0">
        <Label class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ props.label ?? 'Category' }} <span class="text-red-500">*</span>
        </Label>
        <Select v-model="localValue">
            <SelectTrigger class="w-72" :disabled="disabled" :class="{
                'ring-2 ring-red-500 border-red-500': props.error,
                'border-gray-300 dark:border-gray-700': !props.error,
            }">
                <SelectValue :placeholder="props.placeholder ?? 'Select Category'" />
            </SelectTrigger>
            <SelectContent>
                <SelectGroup>
                    <SelectItem v-for="opt in props.options" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </SelectItem>
                </SelectGroup>
            </SelectContent>
        </Select>
        <small v-if="props.error" class="mt-1.5 block text-xs text-red-500">{{ props.error }}</small>
    </div>
</template>