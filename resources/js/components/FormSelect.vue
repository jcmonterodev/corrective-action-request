<script setup lang="ts">
import { computed, ref, watch } from 'vue';

interface SelectOption {
    label: string;
    value: string | number;
    [key: string]: any;
}

type OptionInput = SelectOption[] | string[] | number[];

const props = defineProps<{
    modelValue?: string | number | null;
    options?: OptionInput;
    placeholder?: string;
    label?: string;
    error?: string;
    class?: string;
    triggerClass?: string;
    labelClass?: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number | null): void;
    (e: 'select', option: SelectOption | undefined): void;
}>();

const normalizedOptions = computed<SelectOption[]>(() => {
    const raw = props.options ?? [
        { label: 'Active', value: 'active' },   // 👈 lowercase value
        { label: 'Inactive', value: 'inactive' },  // 👈 lowercase value
    ];
    return raw.map((item) => {
        if (typeof item === 'string' || typeof item === 'number') {
            return { label: String(item), value: item };
        }
        return item as SelectOption;
    });
});

const localValue = ref<string | number | null>(props.modelValue ?? null);

watch(() => props.modelValue, (v) => {
    localValue.value = v ?? null;
});

watch(localValue, (v) => {
    emit('update:modelValue', v);
    const selected = normalizedOptions.value.find(o => o.value === v);
    emit('select', selected);
});
</script>

<template>
    <div :class="props.class">
        <Label v-if="props.label" :class="['mb-2', props.labelClass]">
            {{ props.label }}
        </Label>

        <Select v-model="localValue" :disabled="props.disabled">
            <SelectTrigger :class="[
                props.triggerClass ?? 'w-[180px]',
                props.error
                    ? 'ring-2 ring-red-500 border-red-500'
                    : 'border-gray-300',
            ]">
                <SelectValue :placeholder="props.placeholder ?? 'Select status'" />
            </SelectTrigger>

            <SelectContent>
                <SelectGroup>
                    <SelectItem v-for="opt in normalizedOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </SelectItem>
                </SelectGroup>
            </SelectContent>
        </Select>

        <small v-if="props.error" class="text-red-500">{{ props.error }}</small>
    </div>
</template>