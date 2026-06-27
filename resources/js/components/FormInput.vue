<script setup lang="ts">
import { ref, watch } from 'vue';

const props = defineProps<{
  modelValue: string | number;
  label?: string;
  placeholder?: string;
  error?: string;
  type?: 'text' | 'number';
  min?: number; // minimum number allowed
  max?: number; // maximum number allowed
  step?: number; // step for number input
  disabled?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
}>();

// reactive local copy
const localValue = ref(props.modelValue);

// Sync parent → child
watch(() => props.modelValue, v => localValue.value = v);

// Sync child → parent with validation
watch(localValue, v => {
  if (props.type === 'number') {
    // Allow digits and dot
    let numericValue = v.toString().replace(/[^0-9.]/g, '');

    if (numericValue !== '') {
      let num = parseFloat(numericValue);

      // Clamp based on min/max props
      if (props.min !== undefined && num < props.min) num = props.min;
      if (props.max !== undefined && num > props.max) num = props.max;

      numericValue = num.toString();
    }

    localValue.value = numericValue;
    emit('update:modelValue', numericValue);
  } else {
    emit('update:modelValue', v);
  }
});

</script>

<template>
  <div :class="$attrs.class">
    <Label class="mb-2">{{ props.label || 'Input' }}</Label>
    <Input 
      :type="props.type === 'number' ? 'number' : 'text'" 
      v-model="localValue" 
      :placeholder="props.placeholder"   
      :class="{
        'ring-2 ring-red-500': props.error,
        'border-red-500': props.error,
        'border-gray-300': !props.error
      }"
      :min="props.min"
      :max="props.max"
      :step="props.step"
      :disabled="props.disabled"
    />
    <small v-if="props.error" class="text-red-500">{{ props.error }}</small>
  </div>
</template>
