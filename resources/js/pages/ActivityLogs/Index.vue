<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import { router } from '@inertiajs/vue3';

import { Input } from '@/components/ui/input';
import { Pagination, PaginationContent, PaginationEllipsis, PaginationItem, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { getFullName, type NameParts } from '@/composables/useInitials'; // 👈 import
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import activityLogs from '@/routes/activity-logs';
import { type BreadcrumbItem } from '@/types';

import { useDebounceFn } from '@vueuse/core';
import { ArrowDownWideNarrow, ArrowUpNarrowWide } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Activity Logs', href: dashboard().url },
];

const targetRoute = activityLogs.index().url;

interface ActivityLog {
    id: number;
    user?: NameParts | null;  // 👈 updated from string to NameParts
    action: string;
    page: string;
    changes?: {
        old: Record<string, any>;
        new: Record<string, any>;
        changed: string[];
    };
    created_at: string;
}

interface TableData {
    data: ActivityLog[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

const props = defineProps<{
    tableData: TableData;
    filters: {
        search?: string;
        per_page?: number;
        sort_key?: string;
        sort_order?: string;
    };
    entriesOptions?: number[];
    errors?: Record<string, string[]>;
}>();

const searchQuery = ref<string>(props.filters.search || '');
const entriesPerPage = ref<number>(props.filters.per_page || 5);
const sortKey = ref<string>(props.filters.sort_key || 'user');
const sortAsc = ref<boolean>(props.filters.sort_order !== 'desc');
const currentPage = computed(() => props.tableData.current_page);
const errors = ref<Record<string, string[]>>(props.errors || {});
const tableData = computed(() => props.tableData);

const columns = [
    { key: 'user', label: 'User', sortable: true },
    { key: 'page', label: 'Page', sortable: true },
    { key: 'action', label: 'Action', sortable: true },
    { key: 'old', label: 'Old' },
    { key: 'new', label: 'New' },
    { key: 'created_at', label: 'Date', sortable: true },
];

function resetErrors() {
    errors.value = {};
}

function buildQueryParams(page?: number) {
    const params: Record<string, any> = {};

    const trimmedSearch = searchQuery.value?.trim();
    if (trimmedSearch) {
        params.search = trimmedSearch;
    }

    if (entriesPerPage.value !== 5) {
        params.per_page = entriesPerPage.value;
    }

    params.sort_key = sortKey.value;
    params.sort_order = sortAsc.value ? 'asc' : 'desc';

    if (page && page > 1) {
        params.page = page;
    }

    return params;
}

const debouncedSearch = useDebounceFn(() => {
    resetErrors();
    router.get(targetRoute, buildQueryParams(1), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}, 500);

watch(searchQuery, () => {
    debouncedSearch();
});

watch(entriesPerPage, () => {
    resetErrors();
    router.get(targetRoute, buildQueryParams(1), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
});

function sortBy(key: string) {
    if (sortKey.value === key) {
        sortAsc.value = !sortAsc.value;
    } else {
        sortKey.value = key;
        sortAsc.value = true;
    }
    resetErrors();
    router.get(targetRoute, buildQueryParams(1), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}

function goToPage(page: number) {
    resetErrors();
    router.get(targetRoute, buildQueryParams(page), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}

function prevPage() {
    if (currentPage.value > 1) {
        goToPage(currentPage.value - 1);
    }
}

function nextPage() {
    if (currentPage.value < props.tableData.last_page) {
        goToPage(currentPage.value + 1);
    }
}

const pageNumbers = computed<(number | string)[]>(() => {
    const total = props.tableData.last_page;
    const current = currentPage.value;
    const pages: (number | string)[] = [];

    if (total <= 5) {
        for (let i = 1; i <= total; i++) pages.push(i);
    } else {
        pages.push(1);
        if (current > 3) pages.push('...');
        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);
        for (let i = start; i <= end; i++) pages.push(i);
        if (current < total - 2) pages.push('...');
        pages.push(total);
    }

    return pages;
});

const entriesList = computed(() => [5, 10, 25, 50]);

const formatValue = (value: any) => {
    if (Array.isArray(value)) return value.join(', ');
    if (value === null || value === undefined) return '—';
    return String(value);
};

function getTitleFromController(controllerName: string) {
    let name = controllerName.replace(/Controller$/, '');
    name = name.replace(/([a-z])([A-Z])/g, '$1 $2');
    return name;
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4 space-y-4">
            <h1 class="text-xl font-bold">Activity Logs</h1>

            <div v-if="errors && Object.keys(errors).length" class="mb-5">
                <Alert variant="destructive">
                    <AlertCircleIcon />
                    <AlertTitle>Validation Error</AlertTitle>
                    <AlertDescription>
                        <ul class="list-disc pl-5">
                            <li v-for="(messages, field) in errors" :key="field">
                                {{ messages[0] }}
                            </li>
                        </ul>
                    </AlertDescription>
                </Alert>
            </div>

            <!-- Controls -->
            <div class="mb-2 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span>Show</span>
                    <Select v-model="entriesPerPage">
                        <SelectTrigger class="w-[80px]">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem v-for="entry in entriesList" :key="entry" :value="entry">
                                    {{ entry }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <span>entries</span>
                </div>

                <Input v-model="searchQuery" type="text" placeholder="Search..." class="md:w-50" />
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded border border-gray-200 dark:border-gray-700">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-100 dark:bg-neutral-800">
                        <tr>
                            <th v-for="col in columns" :key="col.key"
                                class="cursor-pointer px-4 py-2 text-left text-gray-700 dark:text-gray-200"
                                @click="col.sortable ? sortBy(col.key) : null">
                                {{ col.label }}
                                <ArrowUpNarrowWide v-if="sortKey === col.key && sortAsc"
                                    class="-mt-1 inline-block h-4 w-4" />
                                <ArrowDownWideNarrow v-else-if="sortKey === col.key && !sortAsc"
                                    class="-mt-1 inline-block h-4 w-4" />
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-black">
                        <tr v-for="item in tableData.data" :key="item.id"
                            class="hover:bg-gray-50 dark:hover:bg-neutral-800">

                            <!-- 👈 updated — uses getFullName from composable -->
                            <td class="px-4 py-2 text-gray-800 dark:text-gray-100">
                                {{ item.user ? getFullName(item.user) : 'System' }}
                            </td>
                            <td class="px-4 py-2 text-gray-800 dark:text-gray-100">{{ getTitleFromController(item.page)
                            }}</td>
                            <td class="px-4 py-2 text-gray-800 dark:text-gray-100">{{ item.action }}</td>

                            <!-- OLD column -->
                            <td class="px-4 py-2 align-top">
                                <div v-if="item.changes?.old" class="space-y-1 text-xs">
                                    <div v-for="(value, key) in item.changes.old" :key="key" class="flex gap-2">
                                        <span class="w-20 text-muted-foreground">{{ key }}</span>
                                        <span :class="item.changes.changed.includes(key)
                                            ? 'rounded bg-red-100 px-1 text-red-700 font-semibold'
                                            : ''">
                                            {{ formatValue(value) }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- NEW column -->
                            <td class="px-4 py-2 align-top">
                                <div v-if="item.changes?.new" class="space-y-1 text-xs">
                                    <div v-for="(value, key) in item.changes.new" :key="key" class="flex gap-2">
                                        <span class="w-20 text-muted-foreground">{{ key }}</span>
                                        <span :class="item.changes.changed.includes(key)
                                            ? 'rounded bg-green-100 px-1 text-green-700 font-semibold'
                                            : ''">
                                            {{ formatValue(value) }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Date -->
                            <td class="px-4 py-2 text-gray-800 dark:text-gray-100">
                                {{ new Date(item.created_at).toLocaleString() }}
                            </td>
                        </tr>

                        <tr v-if="tableData.data.length === 0">
                            <td :colspan="columns.length" class="py-4 text-center text-gray-500 dark:text-gray-400">
                                No data found
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-2 flex items-center justify-between">
                <div>
                    Showing {{ tableData.from || 0 }} to {{ tableData.to || 0 }} of {{ tableData.total }} entries
                </div>

                <div class="flex items-center space-x-1">
                    <Pagination :total="tableData.total" :items-per-page="tableData.per_page">
                        <PaginationContent>
                            <PaginationPrevious :disabled="currentPage === 1" @click="prevPage">
                                Previous
                            </PaginationPrevious>

                            <template v-for="(page, index) in pageNumbers" :key="index">
                                <PaginationItem v-if="typeof page === 'number'" :value="page"
                                    :is-active="page === currentPage" @click="goToPage(page)">
                                    {{ page }}
                                </PaginationItem>
                                <PaginationEllipsis v-else>{{ page }}</PaginationEllipsis>
                            </template>

                            <PaginationNext :disabled="currentPage === tableData.last_page" @click="nextPage">
                                Next
                            </PaginationNext>
                        </PaginationContent>
                    </Pagination>
                </div>
            </div>
        </div>
    </AppLayout>
</template>