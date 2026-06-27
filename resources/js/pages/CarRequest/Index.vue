<script setup lang="ts">
import { ref, watch } from 'vue';

import { Head, router } from '@inertiajs/vue3';

import DataTable from '@/components/DataTable.vue';
import FilterBar, { type FilterField, type FilterValues } from '@/components/FilterBar.vue';
import FlashToast from '@/components/FlashToast.vue';
import { useCan } from '@/composables/useCan';
import { useFormatters } from '@/composables/useFormatter';
import { categoryOptions } from '@/constants/categoryOptions';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import carRequests from '@/routes/car-requests';
import { type BreadcrumbItem } from '@/types';
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CAR Requests', href: dashboard().url },
];

const can = useCan();
const targetRoute = carRequests.index().url;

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
        status?: string;
        category?: string;
        source?: string;
        date_from?: string;
        date_to?: string;
    };
    errors?: Record<string, string[]>;
}>();

const entries = [5, 10, 25, 50];
const { formatDate, formatCategory } = useFormatters();

// ── Status chip colour map ─────────────────────────────────────────────────
const statusChipClass: Record<string, string> = {
    'open': 'bg-[#f1efe8] text-[#5f5e5a] border-[#d3d1c7]',
    'in-progress': 'bg-[#e6f1fb] text-[#185fa5] border-[#b5d4f4]',
    'closed': 'bg-[#eaf3de] text-[#3b6d11] border-[#c0dd97]',
    'cancel': 'bg-[#d3d1c7] text-[#444441] border-[#b4b2a9]',
    'escalated': 'bg-[#fcebeb] text-[#a32d2d] border-[#f7c1c1]',
};

// ── Field definitions ──────────────────────────────────────────────────────
const filterFields: FilterField[] = [
    {
        type: 'select',
        key: 'status',
        label: 'Status',
        options: [
            { value: 'open', label: 'Open' },
            { value: 'in-progress', label: 'In-progress' },
            { value: 'closed', label: 'Closed' },
            { value: 'cancel', label: 'Cancelled' },
            { value: 'escalated', label: 'Escalated' },
        ],
        chipClass: (v) => statusChipClass[v] ?? 'bg-blue-50 text-blue-800 border-blue-200',
    },
    {
        type: 'select',
        key: 'category',
        label: 'Category',
        options: categoryOptions,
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
        type: 'date-range',
        key: 'date_issued',    // expands to date_issued_from / date_issued_to in URL
        label: 'Date issued',
    },
];

// ── Extra filter state ─────────────────────────────────────────────────────
const extraFilters = ref<FilterValues>({
    status: props.filters.status ?? undefined,
    category: props.filters.category ?? undefined,
    source: props.filters.source ?? undefined,
    date_issued_from: props.filters.date_from ?? undefined,
    date_issued_to: props.filters.date_to ?? undefined,
});

watch(extraFilters, (filters) => {
    const params: Record<string, any> = {
        search: props.filters.search || undefined,
        per_page: props.filters.per_page !== 10 ? props.filters.per_page : undefined,
        sort_key: props.filters.sort_key !== 'car_no' ? props.filters.sort_key : undefined,
        sort_order: props.filters.sort_order === 'desc' ? 'desc' : undefined,
        ...filters,
    };

    // remap date_issued_* → date_from / date_to for the controller
    if (params.date_issued_from) { params.date_from = params.date_issued_from; }
    if (params.date_issued_to) { params.date_to = params.date_issued_to; }
    delete params.date_issued_from;
    delete params.date_issued_to;

    Object.keys(params).forEach(k => !params[k] && delete params[k]);

    router.get(targetRoute, params, {
        preserveState: true,
        preserveScroll: true,
        only: ['tableData', 'filters'],
        replace: true,
    });
}, { deep: true });

// ── Row actions ────────────────────────────────────────────────────────────
const viewCar = (car: { id: number }) => router.get(carRequests.show(car.id));
const addUser = () => router.get(carRequests.create());
const editUser = (car: { id: number }) => router.get(carRequests.edit(car.id));

const deleteUser = (car: any) => {
    if (confirm('Are you sure?')) {
        router.delete(carRequests.destroy(car.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="CAR Requests" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <FlashToast />

        <div class="space-y-4 p-4">
            <div class="flex items-center justify-between">
                <Button v-if="can('createCarRequests')" @click="addUser" variant="custom" class="min-w-30">
                    <CirclePlus :stroke-width="2.25" /> Create CAR
                </Button>
            </div>

            <!-- Generic filter bar — swap fields for any other page -->
            <FilterBar v-model="extraFilters" :fields="filterFields" />

            <DataTable :targetRoute="targetRoute" :tableData="tableData" :filters="filters"
                :extraFilters="(extraFilters as Record<string, string>)" :deleteLabel="(item) => `CAR-${item.car_no}`"
                :columns="[
                    { key: 'car_no', label: 'CAR No', sortable: true },
                    { key: 'date_issued', label: 'Date Issued', sortable: true, formatter: formatDate },
                    { key: 'findings', label: 'Title / Summary', sortable: true },
                    { key: 'category', label: 'Category', sortable: true, formatter: formatCategory },
                    { key: 'status', label: 'Status', sortable: false, isStatus: true },
                ]" :actions="[
                    {
                        label: 'View',
                        handler: viewCar,
                        variant: 'secondary',
                        isShow: can('viewCarRequests'),
                    },
                    {
                        label: 'Edit',
                        handler: editUser,
                        variant: 'outline',
                        isShow: can('updateCarRequests'),
                    },
                    {
                        label: 'Delete',
                        handler: deleteUser,
                        variant: 'destructive',
                        isShow: (row: any) => can('deleteCarRequests') && row.status.trim() === 'open',
                    },
                ]" :entriesOptions="entries" :errors="errors" />
        </div>
    </AppLayout>
</template>