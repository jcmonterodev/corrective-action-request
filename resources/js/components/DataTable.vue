<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import { router } from '@inertiajs/vue3';

import ConfirmModal from '@/components/ConfirmModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Pagination, PaginationContent, PaginationEllipsis, PaginationItem, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useStatusConfig } from '@/composables/useStatusConfig';

import { useDebounceFn } from '@vueuse/core';
import { ArrowDownWideNarrow, ArrowUpNarrowWide, PhilippinePeso } from 'lucide-vue-next';

// ── Types ──────────────────────────────────────────────────────────────────
interface Item {
    id: number;
    name: string;
}

interface Column {
    key: string;
    label: string;
    sortable?: boolean;
    isStatus?: boolean;
    amount?: boolean;
    badgeKey?: string;
    default?: string;
    formatter?: (value: any, item?: any) => string;
}

interface Action<T = any> {
    label: string;
    handler: (item: T) => void;
    variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link' | 'custom' | null;
    class?: string;
    isShow?: boolean | ((item: T) => boolean);
    editKey?: string;
}

interface PaginatedData {
    data: any[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

const props = defineProps<{
    targetRoute: string | { url: string };
    tableData: PaginatedData;
    filters: {
        search?: string;
        per_page?: number;
        sort_key?: string;
        sort_order?: string;
    };
    columns: Column[];
    actions?: Action[];
    entriesOptions?: number[];
    errors?: Record<string, string[]>;
    deleteLabel?: (item: any) => string;
}>();

// ── Resolve route to string ────────────────────────────────────────────────
const resolvedRoute = computed(() => {
    return typeof props.targetRoute === 'string'
        ? props.targetRoute
        : props.targetRoute.url;
});

// ── Status composable ──────────────────────────────────────────────────────
const { getPill, getDot, getLabel, isOverdue } = useStatusConfig();

const resolveStatusPill = (status: string, item: any): string => {
    if (isOverdue(item.timeline ?? null, status)) return getPill('overdue');
    return getPill(status);
};

const resolveStatusLabel = (status: string, item: any): string => {
    if (isOverdue(item.timeline ?? null, status)) return getLabel('overdue');
    return getLabel(status);
};

const resolveStatusDot = (status: string, item: any): string => {
    if (isOverdue(item.timeline ?? null, status)) return getDot('overdue');
    return getDot(status);
};

// ── Table state ────────────────────────────────────────────────────────────
const searchQuery = ref<string>(props.filters.search || '');
const entriesPerPage = ref<number>(props.filters.per_page || 5);
const sortKey = ref<string>(props.filters.sort_key || 'name');
const sortAsc = ref<boolean>(props.filters.sort_order !== 'desc');
const currentPage = computed(() => props.tableData.current_page);
const errors = ref<Record<string, string[]>>(props.errors || {});

function resetErrors() {
    errors.value = {};
}

function buildQueryParams(page?: number) {
    const params: Record<string, any> = {};
    const trimmedSearch = searchQuery.value?.trim();
    if (trimmedSearch) params.search = trimmedSearch;
    if (entriesPerPage.value !== 5) params.per_page = entriesPerPage.value;
    if (sortKey.value !== 'name') params.sort_key = sortKey.value;
    if (!sortAsc.value) params.sort_order = 'desc';
    if (page && page > 1) params.page = page;
    return params;
}

const debouncedSearch = useDebounceFn(() => {
    resetErrors();
    router.get(resolvedRoute.value, buildQueryParams(1), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}, 500);

watch(searchQuery, () => debouncedSearch());

watch(entriesPerPage, () => {
    resetErrors();
    router.get(resolvedRoute.value, buildQueryParams(1), {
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
    router.get(resolvedRoute.value, buildQueryParams(1), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}

function goToPage(page: number) {
    resetErrors();
    router.get(resolvedRoute.value, buildQueryParams(page), {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}

function prevPage() {
    if (currentPage.value > 1) goToPage(currentPage.value - 1);
}

function nextPage() {
    if (currentPage.value < props.tableData.last_page) goToPage(currentPage.value + 1);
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

const entriesList = computed(() => props.entriesOptions ?? [5, 10, 25, 50]);

// ── Delete modal ───────────────────────────────────────────────────────────
const showModal = ref(false);
const selectedDeleteItem = ref<Item | null>(null);
const deleting = ref(false);

const openDeleteModal = (item: any) => {
    selectedDeleteItem.value = item;
    showModal.value = true;
};

function handleAction(item: any, action: Action) {
    const label = action.label.toLowerCase();
    if (label === 'edit') {
        const id = action.editKey ? item[action.editKey] : item.id;
        router.get(`${resolvedRoute.value}/${id}/edit`);
        return;
    }
    if (label === 'delete') {
        item.name = props.deleteLabel
            ? props.deleteLabel(item)
            : (item.name || item.ingredient || 'this item');
        openDeleteModal(item);
        return;
    }
    if (action.handler) action.handler(item);
}

const deleteItem = () => {
    if (deleting.value || !selectedDeleteItem.value) return;
    deleting.value = true;
    router.delete(`${resolvedRoute.value}/${selectedDeleteItem.value.id}`, {
        onSuccess: () => {
            showModal.value = false;
            selectedDeleteItem.value = null;
            deleting.value = false;
        },
        preserveScroll: true,
    });
};

const isActionVisible = (action: Action, item: any): boolean => {
    if (typeof action.isShow === 'function') return action.isShow(item);
    return action.isShow ?? true;
};
</script>

<template>
    <div>
        <!-- Validation errors -->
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
                        <th v-for="col in props.columns" :key="col.key"
                            class="cursor-pointer items-center px-4 py-2 text-left text-gray-700 dark:text-gray-200"
                            @click="col.sortable ? sortBy(col.key) : null">
                            {{ col.label }}
                            <ArrowUpNarrowWide v-if="sortKey === col.key && sortAsc"
                                class="-mt-1 inline-block h-4 w-4" />
                            <ArrowDownWideNarrow v-else-if="sortKey === col.key && !sortAsc"
                                class="-mt-1 inline-block h-4 w-4" />
                        </th>
                        <th v-if="props.actions?.length" class="px-4 py-2 text-center text-gray-700 dark:text-gray-200">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-black">
                    <tr v-for="item in tableData.data" :key="item.id || item.key"
                        class="hover:bg-gray-50 dark:hover:bg-neutral-800">

                        <td v-for="col in props.columns" :key="col.key"
                            class="px-4 py-2 text-gray-800 dark:text-gray-100">

                            <!-- Status pill (isStatus column) -->
                            <template v-if="col.isStatus">
                                <span class="status-pill" :class="resolveStatusPill(item[col.key], item)">
                                    <span class="dot" :class="resolveStatusDot(item[col.key], item)"></span>
                                    {{ resolveStatusLabel(item[col.key], item) }}
                                </span>
                            </template>

                            <!-- Inline badge next to a value (badgeKey column) -->
                            <template v-else-if="col.badgeKey">
                                <div class="flex items-center gap-2">
                                    <span>{{ col.formatter ? col.formatter(item[col.key]) : item[col.key] }}</span>
                                    <span class="status-pill" :class="resolveStatusPill(item[col.badgeKey], item)">
                                        <span class="dot" :class="resolveStatusDot(item[col.badgeKey], item)"></span>
                                        {{ resolveStatusLabel(item[col.badgeKey], item) }}
                                    </span>
                                </div>
                            </template>

                            <!-- Default cell -->
                            <template v-else>
                                <div class="flex items-center">
                                    <PhilippinePeso v-if="col.amount" class="h-4 w-4" />
                                    <span>{{ col.formatter ? col.formatter(item[col.key], item) : (item[col.key] ??
                                        col.default ?? '—') }}</span>
                                </div>
                            </template>


                        </td>

                        <!-- Action buttons -->
                        <td v-if="props.actions?.length" class="flex space-x-2 px-4 py-2 text-center">
                            <Button v-for="action in props.actions?.filter(a => isActionVisible(a, item))"
                                :key="action.label" :variant="action.variant || 'outline'" size="sm"
                                :class="['flex items-center gap-1', action.class]"
                                @click="() => handleAction(item, action)">

                                <template v-if="action.label === 'Edit'">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path
                                            d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" />
                                        <path d="m15 5 4 4" />
                                    </svg>
                                </template>

                                <template v-else-if="action.label === 'View'">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path
                                            d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </template>

                                <template v-else-if="action.label === 'Delete'">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M10 11v6" />
                                        <path d="M14 11v6" />
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                        <path d="M3 6h18" />
                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                    </svg>
                                </template>

                                {{ action.label !== 'Delete' ? action.label : '' }}
                            </Button>
                        </td>
                    </tr>

                    <!-- Empty state -->
                    <tr v-if="tableData.data.length === 0">
                        <td :colspan="props.columns.length + (props.actions?.length ? 1 : 0)"
                            class="py-4 text-center text-gray-500 dark:text-gray-400">
                            No data found
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-2 flex items-center justify-between">
            <div>
                Showing {{ tableData.from || 0 }} to {{ tableData.to || 0 }} of
                {{ tableData.total }} entries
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

        <!-- Delete confirm modal -->
        <ConfirmModal :show="showModal" title="Delete CAR?" message="This will permanently delete"
            :name="`${selectedDeleteItem?.name}`" variant="destructive" confirm-label="Yes, Delete"
            cancel-label="No, Keep it" :processing="deleting" @confirm="deleteItem" @cancel="showModal = false" />
    </div>
</template>

<style scoped>
.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 500;
    padding: 3px 9px;
    border-radius: 9999px;
    white-space: nowrap;
}

.pill-open {
    background: #f1efe8;
    color: #5f5e5a;
}

.pill-inprogress {
    background: #e6f1fb;
    color: #185fa5;
}

.pill-escalated {
    background: #fcebeb;
    color: #a32d2d;
}

.pill-closed {
    background: #eaf3de;
    color: #3b6d11;
}

.pill-cancel {
    background: #d3d1c7;
    color: #444441;
}

.dot {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    display: inline-block;
    flex-shrink: 0;
}

.dot-gray {
    background: #888780;
}

.dot-blue {
    background: #378add;
    animation: pulse 2s infinite;
}

.dot-red {
    background: #e24b4a;
    animation: pulse 2s infinite;
}

.dot-green {
    background: #639922;
}

@keyframes pulse {

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: 0.4;
    }
}
</style>