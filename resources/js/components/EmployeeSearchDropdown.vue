<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

import { getFullName } from '@/composables/useInitials';
import { search as employeeSearchUrl } from '@/routes/employees';


const props = defineProps<{
    modelValue: { id: number; name: string } | null
    placeholder?: string
    error?: string
    disabled?: boolean
}>()

const emit = defineEmits<{
    (e: 'update:modelValue', value: { id: number; name: string }): void
}>()

const search = ref(
    typeof props.modelValue === 'string'
        ? props.modelValue
        : props.modelValue?.name ?? ''
)
const open = ref(false)
const containerRef = ref<HTMLElement | null>(null)
const dropdownRef = ref<HTMLElement | null>(null)
const activeIndex = ref(-1)
const employeesData = ref<{ id: number; firstname: string; middlename: string; lastname: string; extension: string }[]>([])
const loading = ref(false)

let debounceTimer: ReturnType<typeof setTimeout>

const error500 = ref(false)

const fetchEmployees = async (query: string = '') => {
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(async () => {
        loading.value = true
        error500.value = false

        try {
            const res = await fetch(employeeSearchUrl.url({ query: { q: query } }), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
            if (!res.ok) { error500.value = true; employeesData.value = []; return }
            employeesData.value = await res.json()
        } catch {
            error500.value = true
            employeesData.value = []
        } finally {
            loading.value = false
        }
    }, 300)
}

const select = (employee: typeof employeesData.value[0]) => {
    const name = getFullName(employee)
    search.value = name
    emit('update:modelValue', { id: employee.id, name })
    open.value = false
    activeIndex.value = -1
}

const clear = () => {
    search.value = ''
    employeesData.value = []
    emit('update:modelValue', { id: 0, name: '' })
    open.value = false
    activeIndex.value = -1
}

const onFocus = () => {
    if (props.disabled) return
    open.value = true
    fetchEmployees(search.value)
}

const onInput = () => {
    if (props.disabled) return
    open.value = true
    activeIndex.value = -1
    fetchEmployees(search.value)
}

const scrollToActive = () => {
    setTimeout(() => {
        const el = dropdownRef.value?.querySelector<HTMLElement>(`[data-index="${activeIndex.value}"]`)
        el?.scrollIntoView({ block: 'nearest' })
    }, 0)
}

const onKeydown = (e: KeyboardEvent) => {
    if (!open.value) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            open.value = true
            activeIndex.value = 0
            e.preventDefault()
        }
        return
    }

    if (e.key === 'ArrowDown') {
        e.preventDefault()
        activeIndex.value = (activeIndex.value + 1) % employeesData.value.length
        scrollToActive()
    } else if (e.key === 'ArrowUp') {
        e.preventDefault()
        activeIndex.value = (activeIndex.value - 1 + employeesData.value.length) % employeesData.value.length
        scrollToActive()
    } else if (e.key === 'Enter') {
        e.preventDefault()
        if (activeIndex.value >= 0 && employeesData.value[activeIndex.value]) {
            select(employeesData.value[activeIndex.value])
        }
    } else if (e.key === 'Escape') {
        open.value = false
        activeIndex.value = -1
    }
}

const handleClickOutside = (e: MouseEvent) => {
    if (containerRef.value && !containerRef.value.contains(e.target as Node)) {
        open.value = false
        activeIndex.value = -1
        if (!props.modelValue) search.value = ''
        else search.value = props.modelValue?.name ?? ''
    }
}

onMounted(() => document.addEventListener('mousedown', handleClickOutside))
onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleClickOutside)
    clearTimeout(debounceTimer)
})
</script>

<template>
    <div ref="containerRef" class="relative">
        <div class="relative">
            <input v-model="search" type="text" :placeholder="placeholder ?? 'Search employee...'" :disabled="disabled"
                class="w-full border rounded-lg px-3 py-2 pr-8 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:text-gray-400 disabled:dark:text-gray-500 disabled:cursor-not-allowed"
                :class="error
                    ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500'
                    : 'border-gray-300 dark:border-gray-700'" @focus="onFocus" @input="onInput" @keydown="onKeydown" />
            <!-- Loading spinner -->
            <span v-if="loading && !disabled"
                class="absolute right-2 top-1/2 -translate-y-1/2 w-3.5 h-3.5 border-2 border-gray-300 border-t-green-500 rounded-full animate-spin" />
            <!-- Clear button -->
            <button v-else-if="search && !disabled" type="button" @click="clear"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                    stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <!-- Chevron -->
            <svg v-else xmlns="http://www.w3.org/2000/svg"
                class="absolute right-2 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </div>

        <!-- Dropdown -->
        <Transition enter-active-class="transition duration-100 ease-out" enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0" leave-active-class="transition duration-75 ease-in"
            leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 -translate-y-1">
            <div v-if="open && (employeesData.length > 0 || loading || error500)" ref="dropdownRef"
                class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-48 overflow-y-auto">

                <!-- 500 error state -->
                <div v-if="error500" class="px-3 py-2 text-sm text-red-500 dark:text-red-400 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    Something went wrong. Please try again.
                </div>

                <!-- Loading state -->
                <div v-else-if="loading" class="px-3 py-2 text-sm text-gray-400 dark:text-gray-500">
                    Searching...
                </div>

                <template v-else>
                    <div v-if="employeesData.length === 0" class="px-3 py-2 text-sm text-gray-400 dark:text-gray-500">
                        No employees found
                    </div>
                    <button v-for="(emp, i) in employeesData" :key="emp.id" :data-index="i" type="button"
                        @click="select(emp)" @mouseenter="activeIndex = i" @mouseleave="activeIndex = -1"
                        class="w-full text-left px-3 py-2 text-sm transition" :class="[
                            emp.id === modelValue?.id
                                ? 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400'
                                : activeIndex === i
                                    ? 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200'
                                    : 'text-gray-700 dark:text-gray-200'
                        ]">
                        {{ getFullName(emp) }}
                    </button>
                </template>
            </div>
        </Transition>

        <p v-if="error" data-error="true" class="mt-1 text-xs text-red-500">{{ error }}</p>
    </div>
</template>