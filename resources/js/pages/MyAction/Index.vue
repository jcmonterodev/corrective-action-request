<script setup lang="ts">
import { computed } from 'vue';

import { Head, router } from '@inertiajs/vue3';

import DataTable from '@/components/DataTable.vue';
import FilterBar, { type FilterField, type FilterValues } from '@/components/FilterBar.vue';
import FlashToast from '@/components/FlashToast.vue';
import { useFormatters } from '@/composables/useFormatter';
import { categoryOptions } from '@/constants/categoryOptions';
import AppLayout from '@/layouts/AppLayout.vue';
import myActions from '@/routes/my-actions';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Actions', href: '/dashboard' },
];

const targetRoute = myActions.index().url;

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
    tableData: PaginatedData;
    filters: {
        search: string;
        per_page: number;
        sort_key: string;
        sort_order: string;
        car_status?: string;
        action_status?: string;
        source?: string;
        category?: string;
        timeline_from?: string;
        timeline_to?: string;
    };
    errors?: Record<string, string[]>;
}>();

const entries = [5, 10, 25, 50];

const { formatDate, formatCategory } = useFormatters();

const viewCar = (action: { car_id: number }) => {
    router.get(myActions.show(action.car_id).url);
};

const editAction = (action: { car_id: number; id: number }) => {
    router.get(myActions.edit(action.car_id).url);
};

// ── Filter bar ─────────────────────────────────────────────────────────────
const filterFields: FilterField[] = [
    {
        type: 'select',
        key: 'car_status',
        label: 'CAR Status',
        options: [
            { value: 'open', label: 'Open' },
            { value: 'in-progress', label: 'In Progress' },
            { value: 'closed', label: 'Closed' },
            { value: 'cancel', label: 'Cancelled' },
            { value: 'escalated', label: 'Escalated' },
        ],
    },
    {
        type: 'select',
        key: 'action_status',
        label: 'Action Status',
        options: [
            { value: 'pending', label: 'Pending' },
            { value: 'in-progress', label: 'In Progress' },
            { value: 'completed', label: 'Completed' },
            { value: 'overdue', label: 'Overdue' },
        ],
    },
    {
        type: 'select',
        key: 'source',
        label: 'Source',
        options: [
            { value: 'internal', label: 'Internal' },
            { value: 'external', label: 'External' },
        ],
    },
    {
        type: 'select',
        key: 'category',
        label: 'Category',
        options: categoryOptions,
        fallbackLabel: 'Others',
    },
    {
        type: 'date-range',
        key: 'timeline',
        label: 'Timeline',
    },
];

const filterValues = computed<FilterValues>(() => ({
    car_status: props.filters.car_status,
    action_status: props.filters.action_status,
    source: props.filters.source,
    category: props.filters.category,
    timeline_from: props.filters.timeline_from,
    timeline_to: props.filters.timeline_to,
}));

function onFilterChange(values: FilterValues) {
    router.get(targetRoute, {
        search: props.filters.search,
        per_page: String(props.filters.per_page),
        sort_key: props.filters.sort_key,
        sort_order: props.filters.sort_order,
        ...values,
        page: '1',
    }, { preserveState: true, replace: true });
}
</script>

<template>

    <Head title="My Actions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <FlashToast />

        <div class="space-y-4 p-4">
            <FilterBar :model-value="filterValues" :fields="filterFields" @update:model-value="onFilterChange" />

            <DataTable :targetRoute="targetRoute" :tableData="tableData" :filters="filters" :columns="[
                {
                    key: 'car_no',
                    label: 'CAR No',
                    sortable: true,
                    badgeKey: 'car_status',
                },
                { key: 'findings', label: 'Title / Summary', sortable: false },
                {
                    key: 'category',
                    label: 'Category',
                    sortable: false,
                    formatter: formatCategory,
                },
                { key: 'action', label: 'Action Required', sortable: true },
                {
                    key: 'timeline',
                    label: 'Timeline',
                    sortable: true,
                    formatter: formatDate,
                },
                {
                    key: 'status',
                    label: 'Action Status',
                    sortable: false,
                    isStatus: true,
                },
            ]" :actions="[
                {
                    label: 'View',
                    handler: viewCar,
                    variant: 'secondary',
                    isShow: true,
                },
                {
                    label: 'Edit',
                    handler: editAction,
                    variant: 'outline',
                    class: 'dark:border-gray-600',
                    isShow: true,
                    editKey: 'car_id',
                },
            ]" :entriesOptions="entries" :errors="errors" />
        </div>
    </AppLayout>
</template>