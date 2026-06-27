<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import DatePicker from '@/components/FormDatePicker.vue';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

import type { CalendarDate } from '@internationalized/date';
import { parseDate } from '@internationalized/date';
import { ChevronDown, SlidersHorizontal, X } from 'lucide-vue-next';

// ── Types ──────────────────────────────────────────────────────────────────
export interface SelectField {
    type: 'select';
    key: string;
    label: string;
    options: { value: string; label: string }[];
    chipClass?: (value: string) => string;
    fallbackLabel?: string;
}

export interface DateRangeField {
    type: 'date-range';
    key: string;
    label: string;
}

export type FilterField = SelectField | DateRangeField;
export type FilterValues = Record<string, string | undefined>;

const props = defineProps<{
    modelValue: FilterValues;
    fields: FilterField[];
}>();

const emit = defineEmits<{
    'update:modelValue': [values: FilterValues];
}>();

// ── Internal working copy ──────────────────────────────────────────────────
const local = ref<FilterValues>({ ...props.modelValue });
const open = ref(false);

watch(
    () => props.modelValue,
    (v) => { local.value = { ...v }; },
    { deep: true },
);

// ── Date-range key helpers ─────────────────────────────────────────────────
const fromKey = (key: string) => `${key}_from`;
const toKey = (key: string) => `${key}_to`;

// ── CalendarDate ↔ string (YYYY-MM-DD) helpers ────────────────────────────
function toCalendarDate(str: string | undefined): CalendarDate | undefined {
    if (!str) return undefined;
    try { return parseDate(str); } catch { return undefined; }
}

function fromCalendarDate(date: CalendarDate | undefined): string | undefined {
    return date?.toString(); // CalendarDate.toString() returns YYYY-MM-DD
}

// ── Active chips ───────────────────────────────────────────────────────────
interface Chip {
    removeKey: string;
    label: string;
    colorClass: string;
}

const defaultChipClass = 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950 dark:text-blue-200 dark:border-blue-800';

const activeChips = computed<Chip[]>(() => {
    return props.fields.flatMap((field): Chip[] => {
        if (field.type === 'select') {
            const val = local.value[field.key];
            if (!val) return [];
            const opt = field.options.find(o => o.value === val);
            const label = opt?.label ?? field.fallbackLabel ?? 'Others';
            const color = field.chipClass?.(val) ?? defaultChipClass;
            return [{ removeKey: field.key, label: `${field.label}: ${label}`, colorClass: color }];
        }

        const from = local.value[fromKey(field.key)];
        const to = local.value[toKey(field.key)];
        if (!from && !to) return [];
        const rangeLabel = from && to
            ? `${field.label}: ${from} → ${to}`
            : from
                ? `${field.label}: from ${from}`
                : `${field.label}: until ${to}`;
        return [{ removeKey: field.key, label: rangeLabel, colorClass: defaultChipClass }];
    });
});

const activeCount = computed(() => activeChips.value.length);

// ── Apply / remove ─────────────────────────────────────────────────────────
function apply() {
    emit('update:modelValue', clean(local.value));
    open.value = false;
}

function removeChip(removeKey: string) {
    const field = props.fields.find(f => f.key === removeKey);
    const next = { ...local.value };

    if (field?.type === 'date-range') {
        delete next[fromKey(removeKey)];
        delete next[toKey(removeKey)];
    } else {
        delete next[removeKey];
    }

    local.value = next;
    emit('update:modelValue', clean(next));
}

function clearAll() {
    local.value = {};
    emit('update:modelValue', {});
}

function clean(values: FilterValues): FilterValues {
    return Object.fromEntries(
        Object.entries(values).filter(([, v]) => v !== undefined && v !== ''),
    );
}
</script>

<template>
    <div class="flex flex-col gap-2">

        <!-- Trigger row -->
        <div class="flex flex-wrap items-center gap-2">
            <Popover v-model:open="open">
                <PopoverTrigger as-child>
                    <Button variant="outline" size="sm" class="flex items-center gap-1.5 h-9">
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                        Filters
                        <span v-if="activeCount"
                            class="ml-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-foreground text-[10px] text-background">
                            {{ activeCount }}
                        </span>
                        <ChevronDown class="h-3 w-3 opacity-50 transition-transform duration-150"
                            :class="{ 'rotate-180': open }" />
                    </Button>
                </PopoverTrigger>

                <PopoverContent align="start" class="w-80 p-4">
                    <div class="grid gap-4">

                        <template v-for="field in fields" :key="field.key">

                            <!-- Select field -->
                            <div v-if="field.type === 'select'" class="grid gap-1.5">
                                <label class="text-xs font-medium text-muted-foreground">
                                    {{ field.label }}
                                </label>
                                <Select v-model="local[field.key]">
                                    <SelectTrigger class="h-8 text-sm">
                                        <SelectValue :placeholder="`Any ${field.label.toLowerCase()}`" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem v-for="opt in field.options" :key="opt.value"
                                                :value="opt.value">
                                                {{ opt.label }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                            </div>

                            <!-- Date-range field -->
                            <div v-else-if="field.type === 'date-range'" class="grid gap-1.5">
                                <label class="text-xs font-medium text-muted-foreground">
                                    {{ field.label }}
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <DatePicker :model-value="toCalendarDate(local[fromKey(field.key)])"
                                        placeholder="From"
                                        button-class="w-full h-8 text-xs border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed"
                                        @update:model-value="local[fromKey(field.key)] = fromCalendarDate($event)" />
                                    <DatePicker :model-value="toCalendarDate(local[toKey(field.key)])" placeholder="To"
                                        button-class="w-full h-8 text-xs border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed"
                                        @update:model-value="local[toKey(field.key)] = fromCalendarDate($event)" />
                                </div>
                            </div>

                        </template>

                        <!-- Footer actions -->
                        <div class="flex items-center justify-between border-t pt-3">
                            <button class="text-xs text-muted-foreground hover:text-foreground transition-colors"
                                @click="clearAll(); open = false">
                                Reset all
                            </button>
                            <Button size="sm" @click="apply" variant="custom">Apply filters</Button>
                        </div>

                    </div>
                </PopoverContent>
            </Popover>

            <!-- Active chips -->
            <TransitionGroup name="chip" tag="div" class="flex flex-wrap items-center gap-1.5">
                <span v-for="chip in activeChips" :key="chip.removeKey"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="chip.colorClass">
                    {{ chip.label }}
                    <button class="ml-0.5 rounded-full opacity-60 hover:opacity-100 transition-opacity"
                        :aria-label="`Remove ${chip.label} filter`" @click="removeChip(chip.removeKey)">
                        <X class="h-2.5 w-2.5" />
                    </button>
                </span>

                <button v-if="activeChips.length" key="clear-all"
                    class="text-xs text-muted-foreground hover:text-foreground underline underline-offset-2 transition-colors"
                    @click="clearAll">
                    Clear all
                </button>
            </TransitionGroup>
        </div>

    </div>
</template>

<style scoped>
.chip-enter-active,
.chip-leave-active {
    transition: all 0.15s ease;
}

.chip-enter-from,
.chip-leave-to {
    opacity: 0;
    transform: scale(0.9);
}
</style>