<script setup lang="ts">
import { shallowRef, watch } from 'vue'

import { Button } from '@/components/ui/button'
import { Calendar } from '@/components/ui/calendar'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { cn } from '@/lib/utils'

import type { CalendarDate } from '@internationalized/date'
import {
  DateFormatter,
  getLocalTimeZone,
  toCalendarDate,
  today,
} from '@internationalized/date'
import { CalendarIcon } from 'lucide-vue-next'

const props = defineProps<{
  modelValue?: CalendarDate
  label?: string
  placeholder?: string
  error?: string
  buttonClass?: string
  labelClass?: string
  minValue?: CalendarDate
  disabled?: boolean
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: CalendarDate | undefined): void
}>()

const date = shallowRef<CalendarDate | undefined>(
  props.modelValue ? toCalendarDate(props.modelValue) : undefined
)

watch(
  () => props.modelValue,
  (v) => {
    date.value = v ? toCalendarDate(v) : undefined
  }
)

watch(date, (v) => {
  emit('update:modelValue', v ? toCalendarDate(v) : undefined)
})

const df = new DateFormatter('en-US', { dateStyle: 'long' })
const defaultPlaceholder = today(getLocalTimeZone())
</script>

<template>
  <div :class="$attrs.class">
    <label v-if="props.label" :class="cn('block mb-2 font-medium text-sm', props.labelClass)">
      {{ props.label }}<span class="text-red-500">*</span>
    </label>

    <Popover v-slot="{ close }">
      <PopoverTrigger as-child>
        <Button :disabled="props.disabled"
          :class="cn('justify-start text-left font-normal', props.buttonClass, !date && 'text-muted-foreground', props.error && 'border-red-500 ring-2 ring-red-500', props.disabled && 'opacity-50 cursor-not-allowed')">
          <CalendarIcon class="mr-2" />
          {{ date ? df.format(date.toDate(getLocalTimeZone())) : (props.placeholder || 'Pick a date') }}
        </Button>
      </PopoverTrigger>
      <PopoverContent class="w-auto p-0" align="start">
        <Calendar v-model="date" :default-placeholder="defaultPlaceholder" :min-value="props.minValue"
          layout="month-and-year" initial-focus @update:model-value="close" />
      </PopoverContent>
    </Popover>

    <small v-if="props.error" data-error="true" class="text-red-500 mt-1 block">{{ props.error }}</small>
  </div>
</template>