<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import { Head, router, usePage } from '@inertiajs/vue3';

import { useFormatters } from '@/composables/useFormatter';
import { useStatusConfig } from '@/composables/useStatusConfig';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import carRequests from '@/routes/car-requests';
import myActions from '@/routes/my-actions';
import { type BreadcrumbItem } from '@/types';

// ── Types ──────────────────────────────────────────────────────────────────
interface CorrectiveActionSummary {
    n: number;
    action: string;
    owner: string | null;
    initials: string | null;
    timeline: string | null;
    status: 'open' | 'in-progress' | 'completed' | 'overdue';
}

interface CarSummary {
    id: number;
    car_no: string;
    summary: string;
    category: string;
    source: 'external' | 'internal';
    date_issued: string;
    status: 'open' | 'in-progress' | 'escalated' | 'closed' | 'cancel';
    timeline: string | null;
    action_owners: { id: number; name: string; initials: string }[];
    corrective_actions: CorrectiveActionSummary[];
}

interface MyAction {
    id: number;
    car_no: string;
    car_id: number;
    action: string;
    timeline: string | null;
    status: 'open' | 'in-progress' | 'completed' | 'overdue';
}

interface Activity {
    id: number;
    type: 'created' | 'closed' | 'escalated' | 'overdue' | 'updated' | 'cancelled';
    car_no: string;
    description: string;
    performed_by: string;
    created_at: string;
}

interface MonthlyTrend {
    month: string;
    closed: number;
    in_progress: number;
    escalated: number;
    open: number;
}

interface StatusCounts {
    open: number;
    in_progress: number;
    escalated: number;
    closed: number;
    cancel: number;
}

interface Filters {
    status: string;
    search: string;
    sort: string;
    dir: 'asc' | 'desc';
    page: number;
}

interface SourceBreakdown {
    internal: { open: number; closed: number; in_progress: number; escalated: number };
    external: { open: number; closed: number; in_progress: number; escalated: number };
}

const { formatDate, formatCategory } = useFormatters();
const {
    getPill,
    getDot,
    getLabel,
    getHex,
    getAvatarColor,
    isOverdue,
    resolvedStatus,
} = useStatusConfig();

// ── Props ──────────────────────────────────────────────────────────────────
const page = usePage();

const cars = computed(() => (page.props.cars as CarSummary[]) ?? []);
const myActionsData = computed(() => (page.props.myActions as MyAction[]) ?? []);
const activities = computed(() => (page.props.activities as Activity[]) ?? []);
const monthlyTrend = computed(() => (page.props.monthlyTrend as MonthlyTrend[]) ?? []);
const statusCounts = computed(() => (page.props.statusCounts as StatusCounts) ?? { open: 0, in_progress: 0, escalated: 0, closed: 0, cancel: 0 });
const serverFilters = computed(() => (page.props.filters as Filters) ?? { status: '', search: '', sort: 'date_issued', dir: 'desc', page: 1 });
const totalPages = computed(() => (page.props.totalPages as number) ?? 1);
const totalCount = computed(() => (page.props.totalCount as number) ?? 0);

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: dashboard().url }];

// ── Table state ────────────────────────────────────────────────────────────
const activeTab = ref<'all' | 'open' | 'in-progress' | 'escalated' | 'closed' | 'cancel'>(
    (serverFilters.value.status as any) || 'all',
);
const searchQuery = ref(serverFilters.value.search ?? '');
const sortKey = ref<string>(serverFilters.value.sort ?? 'date_issued');
const sortDir = ref<'asc' | 'desc'>(serverFilters.value.dir ?? 'desc');
const currentPage = ref<number>(serverFilters.value.page ?? 1);
const expandedIds = ref<Set<number>>(new Set());
const isLoading = ref(false);

// ── Debounce ───────────────────────────────────────────────────────────────
function debounce<T extends (...args: any[]) => void>(fn: T, delay: number): T {
    let timer: ReturnType<typeof setTimeout>;
    return ((...args: any[]) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    }) as T;
}

// ── Server fetch ───────────────────────────────────────────────────────────
const fetchFromServer = (overrides: Partial<Filters> = {}) => {
    isLoading.value = true;
    router.get(
        dashboard().url,
        {
            status: overrides.status ?? (activeTab.value !== 'all' ? activeTab.value : ''),
            search: overrides.search ?? searchQuery.value,
            sort: overrides.sort ?? sortKey.value,
            dir: overrides.dir ?? sortDir.value,
            page: overrides.page ?? currentPage.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => { isLoading.value = false; },
        },
    );
};

const debouncedSearch = debounce(() => fetchFromServer({ page: 1 }), 350);

// ── Watchers ───────────────────────────────────────────────────────────────
watch(activeTab, (val) => {
    expandedIds.value = new Set();
    currentPage.value = 1;
    fetchFromServer({ status: val !== 'all' ? val : '', page: 1 });
});

watch(searchQuery, () => {
    expandedIds.value = new Set();
    currentPage.value = 1;
    debouncedSearch();
});

// ── Sort ───────────────────────────────────────────────────────────────────
const setSort = (key: string) => {
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = 'asc';
    }
    currentPage.value = 1;
    fetchFromServer({ page: 1 });
};

// ── Pagination ─────────────────────────────────────────────────────────────
const goToPage = (p: number) => {
    if (p < 1 || p > totalPages.value || p === currentPage.value) return;
    currentPage.value = p;
    expandedIds.value = new Set();
    fetchFromServer({ page: p });
};

const pageNumbers = computed(() => {
    const total = totalPages.value;
    const current = currentPage.value;
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const pages: (number | '...')[] = [1];
    if (current > 3) pages.push('...');
    for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) {
        pages.push(i);
    }
    if (current < total - 2) pages.push('...');
    pages.push(total);
    return pages;
});

// ── Expand ─────────────────────────────────────────────────────────────────
const toggleExpand = (id: number) => {
    const next = new Set(expandedIds.value);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    expandedIds.value = next;
};

const canViewAll = computed(() => (page.props.canViewAll as boolean) ?? false);

const handleRowClick = (e: MouseEvent, car: CarSummary) => {
    const target = e.target as HTMLElement;
    if (target.closest('[data-expand-toggle]')) {
        toggleExpand(car.id);
    } else if (canViewAll.value) {
        router.visit(carRequests.show(car.id).url);
    } else {
        router.visit(myActions.show(car.id).url);
    }
};

const handleSubrowClick = (e: MouseEvent, car: CarSummary) => {
    if (canViewAll.value) {
        router.visit(carRequests.show(car.id).url);
    } else {
        router.visit(myActions.show(car.id).url);
    }
};

// ── Charts ─────────────────────────────────────────────────────────────────
const trendChartRef = ref<HTMLCanvasElement | null>(null);
const donutChartRef = ref<HTMLCanvasElement | null>(null);

let trendChartInstance: any = null;
let donutChartInstance: any = null;

const initCharts = () => {
    // @ts-expect-error Chart.js loaded globally via CDN
    if (typeof Chart === 'undefined') return;

    const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? '#888780' : '#73726c';

    const months = monthlyTrend.value.map(m => m.month);
    const closed = monthlyTrend.value.map(m => m.closed);
    const inProg = monthlyTrend.value.map(m => m.in_progress);
    const escData = monthlyTrend.value.map(m => m.escalated);

    if (trendChartRef.value) {
        trendChartInstance?.destroy();
        // @ts-expect-error error
        trendChartInstance = new Chart(trendChartRef.value, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [
                    { label: 'Closed', data: closed, backgroundColor: '#97c459', borderRadius: 3 },
                    { label: 'In Progress', data: inProg, backgroundColor: '#85b7eb', borderRadius: 3 },
                    { label: 'Escalated', data: escData, backgroundColor: '#f09595', borderRadius: 3 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { color: labelColor, font: { size: 11 } } },
                    y: { stacked: true, grid: { color: gridColor }, ticks: { color: labelColor, font: { size: 11 }, stepSize: 1 } },
                },
            },
        });
    }

    if (donutChartRef.value) {
        donutChartInstance?.destroy();
        // @ts-expect-error error
        donutChartInstance = new Chart(donutChartRef.value, {
            type: 'doughnut',
            data: {
                labels: ['Open', 'In Progress', 'Escalated', 'Closed', 'Cancelled'],
                datasets: [{
                    data: [
                        statusCounts.value.open,
                        statusCounts.value.in_progress,
                        statusCounts.value.escalated,
                        statusCounts.value.closed,
                        statusCounts.value.cancel,
                    ],
                    backgroundColor: [
                        getHex('open'),
                        getHex('in-progress'),
                        getHex('escalated'),
                        getHex('closed'),
                        getHex('cancel'),
                    ],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx: any) => ` ${ctx.label}: ${ctx.raw}` } },
                },
            },
        });
    }
};

onMounted(() => initCharts());
watch([monthlyTrend, statusCounts], () => initCharts());

// ── Navigation ─────────────────────────────────────────────────────────────
const goToAction = (carId: number) => router.visit(myActions.edit(carId).url);
const createCar = () => router.visit(carRequests.create().url);

// ── Total count for tab ────────────────────────────────────────────────────
const totalCarsForTab = computed(() => {
    if (activeTab.value === 'all') return totalCount.value;
    const map: Record<string, number> = {
        'open': statusCounts.value.open,
        'in-progress': statusCounts.value.in_progress,
        'escalated': statusCounts.value.escalated,
        'closed': statusCounts.value.closed,
        'cancel': statusCounts.value.cancel,
    };
    return map[activeTab.value] ?? 0;
});

const totalAllCars = computed(() =>
    Object.values(statusCounts.value).reduce((a, b) => a + b, 0)
);

// ── Donut legend ───────────────────────────────────────────────────────────
const donutLegend = computed(() => [
    { key: 'open', label: 'Open', count: statusCounts.value.open },
    { key: 'in-progress', label: 'In Progress', count: statusCounts.value.in_progress },
    { key: 'escalated', label: 'Escalated', count: statusCounts.value.escalated },
    { key: 'closed', label: 'Closed', count: statusCounts.value.closed },
    { key: 'cancel', label: 'Cancelled', count: statusCounts.value.cancel },
]);

// ── Source & closure breakdown ─────────────────────────────────────────────
const sourceBreakdownProp = computed(() =>
    (page.props.sourceBreakdown as SourceBreakdown) ?? {
        internal: { open: 0, closed: 0, in_progress: 0, escalated: 0 },
        external: { open: 0, closed: 0, in_progress: 0, escalated: 0 },
    }
);

const internalTotal = computed(() =>
    Object.values(sourceBreakdownProp.value.internal).reduce((a, b) => a + b, 0)
);
const externalTotal = computed(() =>
    Object.values(sourceBreakdownProp.value.external).reduce((a, b) => a + b, 0)
);
const grandTotal = computed(() => internalTotal.value + externalTotal.value);

const allClosed = computed(() =>
    sourceBreakdownProp.value.internal.closed + sourceBreakdownProp.value.external.closed
);
const allOpen = computed(() =>
    sourceBreakdownProp.value.internal.open + sourceBreakdownProp.value.external.open
);
const allNotClosed = computed(() => grandTotal.value - allClosed.value);

const pct = (n: number, total: number) =>
    total === 0 ? 0 : Math.round((n / total) * 100);

const sourceRows = (src: 'internal' | 'external') => {
    const d = sourceBreakdownProp.value[src];
    return [
        { key: 'open', label: 'Open', value: d.open, color: '#888780' },
        { key: 'closed', label: 'Closed', value: d.closed, color: '#639922' },
        { key: 'in_progress', label: 'In progress', value: d.in_progress, color: '#378ADD' },
        { key: 'escalated', label: 'Escalated', value: d.escalated, color: '#E24B4A' },
    ];
};

// ── Switch to all tab ──────────────────────────────────────────────────────
const goToAllTab = () => {
    activeTab.value = 'all';
    searchQuery.value = '';
    currentPage.value = 1;
};
</script>

<template>

    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6 mb-20">

            <!-- ── Top bar ────────────────────────────────────────────────── -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">CAR Automation</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Corrective Action Request Management</p>
                </div>
                <div class="flex items-center gap-2">
                    <span
                        class="text-xs text-gray-400 dark:text-gray-500 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 bg-white dark:bg-gray-900">
                        {{ new Date().toLocaleDateString('en-US', { month: 'long', year: 'numeric' }) }}
                    </span>
                    <button type="button" @click="createCar" v-if="canViewAll"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-medium text-white bg-green-700 hover:bg-green-800 rounded-lg transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                            stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        New CAR
                    </button>
                </div>
            </div>

            <!-- ── Status metric cards ────────────────────────────────────── -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">

                <!-- Total CARs — clickable, resets to all tab -->
                <div class="bg-blue-50 dark:bg-blue-950/30 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                    :class="activeTab === 'all' && searchQuery === '' ? 'ring-2 ring-blue-400' : ''"
                    @click="goToAllTab">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span
                            class="text-xs font-medium text-blue-600 dark:text-blue-400 uppercase tracking-wide">Total</span>
                    </div>
                    <div class="text-3xl font-semibold text-blue-700 dark:text-blue-300">{{ totalAllCars }}</div>
                    <div class="text-xs text-blue-400 dark:text-blue-500 mt-1">All CARs</div>
                </div>

                <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-gray-200 dark:hover:border-gray-700"
                    :class="activeTab === 'open' ? 'ring-2 ring-gray-400' : ''"
                    @click="activeTab = 'open'; searchQuery = ''">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-gray-400 dark:bg-gray-500"></span>
                        <span
                            class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Open</span>
                    </div>
                    <div class="text-3xl font-semibold text-gray-800 dark:text-gray-100">{{ statusCounts.open }}</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">Awaiting action</div>
                </div>

                <div class="bg-blue-50 dark:bg-blue-950/30 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                    :class="activeTab === 'in-progress' ? 'ring-2 ring-blue-400' : ''"
                    @click="activeTab = 'in-progress'; searchQuery = ''">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                        <span class="text-xs font-medium text-blue-600 dark:text-blue-400 uppercase tracking-wide">In
                            Progress</span>
                    </div>
                    <div class="text-3xl font-semibold text-blue-700 dark:text-blue-300">{{ statusCounts.in_progress }}
                    </div>
                    <div class="text-xs text-blue-400 dark:text-blue-500 mt-1">Actions underway</div>
                </div>

                <div class="bg-red-50 dark:bg-red-950/20 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-red-200 dark:hover:border-red-800"
                    :class="activeTab === 'escalated' ? 'ring-2 ring-red-400' : ''"
                    @click="activeTab = 'escalated'; searchQuery = ''">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                        <span
                            class="text-xs font-medium text-red-600 dark:text-red-400 uppercase tracking-wide">Escalated</span>
                    </div>
                    <div class="text-3xl font-semibold text-red-700 dark:text-red-300">{{ statusCounts.escalated }}
                    </div>
                    <div class="text-xs text-red-400 dark:text-red-500 mt-1">
                        <span v-if="statusCounts.escalated > 0">Needs attention</span>
                        <span v-else>All clear</span>
                    </div>
                </div>

                <div class="bg-green-50 dark:bg-green-950/20 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-green-200 dark:hover:border-green-800"
                    :class="activeTab === 'closed' ? 'ring-2 ring-green-400' : ''"
                    @click="activeTab = 'closed'; searchQuery = ''">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-green-500"></span>
                        <span
                            class="text-xs font-medium text-green-700 dark:text-green-400 uppercase tracking-wide">Closed</span>
                    </div>
                    <div class="text-3xl font-semibold text-green-700 dark:text-green-300">{{ statusCounts.closed }}
                    </div>
                    <div class="text-xs text-green-500 dark:text-green-600 mt-1">Resolved</div>
                </div>

                <div class="bg-gray-100 dark:bg-gray-800 rounded-xl p-4 cursor-pointer hover:shadow-sm transition border border-transparent hover:border-gray-300 dark:hover:border-gray-600"
                    :class="activeTab === 'cancel' ? 'ring-2 ring-gray-400' : ''"
                    @click="activeTab = 'cancel'; searchQuery = ''">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-gray-400"></span>
                        <span
                            class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Cancelled</span>
                    </div>
                    <div class="text-3xl font-semibold text-gray-600 dark:text-gray-400">{{ statusCounts.cancel }}</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">All time</div>
                </div>
            </div>

            <!-- ── Main grid ──────────────────────────────────────────────── -->
            <div class="grid grid-cols-1 xl:grid-cols-[1fr_300px] gap-4 min-w-0">

                <!-- LEFT COLUMN -->
                <div class="space-y-4 min-w-0 overflow-hidden">

                    <!-- ── CAR Table ──────────────────────────────────────── -->
                    <div
                        class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">

                        <!-- Header -->
                        <div class="flex items-center justify-between px-5 pt-4 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">CAR Requests</span>
                                <svg v-if="isLoading" class="w-3.5 h-3.5 text-green-500 animate-spin" fill="none"
                                    viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z" />
                                </svg>
                            </div>
                            <div class="relative">
                                <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                                <input v-model="searchQuery" type="text" placeholder="Search..."
                                    class="pl-8 pr-3 py-1.5 text-xs border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-green-500 w-44" />
                            </div>
                        </div>

                        <!-- Status tabs -->
                        <div class="flex gap-0 border-b border-gray-200 dark:border-gray-700 px-5">
                            <button
                                v-for="tab in (['all', 'open', 'in-progress', 'escalated', 'closed', 'cancel'] as const)"
                                :key="tab" type="button" @click="activeTab = tab; searchQuery = ''"
                                class="px-3 py-2 text-xs font-medium transition -mb-px capitalize" :class="activeTab === tab
                                    ? 'text-green-600 dark:text-green-400 border-b-2 border-green-500'
                                    : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300'">
                                {{ tab === 'in-progress' ? 'In Progress' : tab === 'cancel' ? 'Cancelled' :
                                    tab.charAt(0).toUpperCase() + tab.slice(1) }}
                            </button>
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs min-w-[650px]" style="table-layout:fixed">
                                <colgroup>
                                    <col style="width:88px">
                                    <col style="width:180px">
                                    <col style="width:70px">
                                    <col style="width:120px">
                                    <col style="width:90px">
                                    <col style="width:96px">
                                    <col style="width:72px">
                                    <col style="width:36px">
                                </colgroup>
                                <thead>
                                    <tr class="border-b border-gray-100 dark:border-gray-800">
                                        <th v-for="col in [
                                            { key: 'car_no', label: 'CAR No.' },
                                            { key: 'summary', label: 'Findings' },
                                            { key: 'source', label: 'Source' },
                                            { key: 'category', label: 'Category' },
                                            { key: 'date_issued', label: 'Date Issued' },
                                            { key: 'status', label: 'Status' },
                                        ]" :key="col.key"
                                            class="text-left px-3 py-2.5 font-medium text-gray-400 dark:text-gray-500 cursor-pointer hover:text-gray-600 dark:hover:text-gray-300 select-none"
                                            @click="setSort(col.key)">
                                            <span class="flex items-center gap-1">
                                                {{ col.label }}
                                                <svg v-if="sortKey === col.key" class="w-3 h-3 flex-shrink-0"
                                                    fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        :d="sortDir === 'asc' ? 'M4.5 15.75l7.5-7.5 7.5 7.5' : 'M19.5 8.25l-7.5 7.5-7.5-7.5'" />
                                                </svg>
                                            </span>
                                        </th>
                                        <th class="text-left px-3 py-2.5 font-medium text-gray-400 dark:text-gray-500">
                                            Actions</th>
                                        <th class="px-2 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Loading skeleton -->
                                    <template v-if="isLoading">
                                        <tr v-for="n in 10" :key="`skel-${n}`"
                                            class="border-b border-gray-50 dark:border-gray-800/60">
                                            <td v-for="c in 8" :key="c" class="px-3 py-3">
                                                <div class="h-3 bg-gray-100 dark:bg-gray-800 rounded animate-pulse">
                                                </div>
                                            </td>
                                        </tr>
                                    </template>

                                    <!-- Empty state -->
                                    <tr v-else-if="cars.length === 0">
                                        <td colspan="8"
                                            class="text-center py-10 text-gray-400 dark:text-gray-500 text-xs italic">
                                            No CAR requests found.
                                        </td>
                                    </tr>

                                    <!-- Data rows -->
                                    <template v-else v-for="car in cars" :key="car.id">
                                        <tr class="border-b border-gray-50 dark:border-gray-800/60 transition-colors cursor-pointer"
                                            :class="[expandedIds.has(car.id) ? 'bg-gray-50 dark:bg-gray-800/40' : 'hover:bg-gray-50 dark:hover:bg-gray-800/40']"
                                            @click="handleRowClick($event, car)">

                                            <td
                                                class="px-3 py-3 font-mono font-semibold text-gray-700 dark:text-gray-200 truncate">
                                                {{ car.car_no }}
                                            </td>
                                            <td class="px-3 py-3 text-gray-600 dark:text-gray-300 truncate"
                                                :title="car.summary">
                                                {{ car.summary }}
                                            </td>
                                            <td class="px-3 py-3 text-gray-500 dark:text-gray-400 capitalize">
                                                {{ car.source }}
                                            </td>
                                            <td class="px-3 py-3 text-gray-500 dark:text-gray-400 truncate"
                                                :title="car.category">
                                                {{ formatCategory(car.category) }}
                                            </td>
                                            <td class="px-3 py-3 text-gray-500 dark:text-gray-400">
                                                {{ formatDate(car.date_issued) }}
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="status-pill" :class="getPill(car.status)">
                                                    <span class="dot" :class="getDot(car.status)"></span>
                                                    {{ getLabel(car.status) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="flex items-center gap-1 flex-wrap">
                                                    <span v-for="action in car.corrective_actions" :key="action.n"
                                                        class="w-2 h-2 rounded-full flex-shrink-0"
                                                        :style="{ background: getHex(action.status) }"
                                                        :title="`Action #${action.n}: ${action.status}`">
                                                    </span>
                                                    <span class="text-[10px] text-gray-400 dark:text-gray-500 ml-0.5">
                                                        {{ car.corrective_actions.length }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-2 py-3 text-center" data-expand-toggle>
                                                <span data-expand-toggle
                                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 dark:text-gray-500 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-all duration-150"
                                                    :style="expandedIds.has(car.id) ? 'transform:rotate(90deg)' : 'transform:rotate(0deg)'">
                                                    <svg class="w-4 h-4 pointer-events-none" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                                    </svg>
                                                </span>
                                            </td>
                                        </tr>

                                        <!-- Expanded sub-rows -->
                                        <tr v-if="expandedIds.has(car.id)" :key="`${car.id}-sub`"
                                            class="border-b border-gray-100 dark:border-gray-800">
                                            <td colspan="8" class="p-0">
                                                <div
                                                    class="bg-gray-50 dark:bg-gray-800/60 border-t border-gray-100 dark:border-gray-800 px-4 py-3">
                                                    <div class="grid gap-2 px-2 pb-1.5 mb-1 border-b border-gray-200 dark:border-gray-700"
                                                        style="grid-template-columns: 20px minmax(0,2fr) minmax(0,1fr) 80px 90px">
                                                        <span
                                                            class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide">#</span>
                                                        <span
                                                            class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide">Action</span>
                                                        <span
                                                            class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide">Owner</span>
                                                        <span
                                                            class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide">Timeline</span>
                                                        <span
                                                            class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide">Status</span>
                                                    </div>

                                                    <div v-if="car.corrective_actions.length === 0"
                                                        class="text-xs text-gray-400 dark:text-gray-500 italic py-2 px-2">
                                                        No corrective actions added yet.
                                                    </div>

                                                    <div v-for="action in car.corrective_actions" :key="action.n"
                                                        class="grid gap-2 px-2 py-2 rounded-lg mb-1 last:mb-0 items-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/60 transition-colors"
                                                        style="grid-template-columns: 20px minmax(0,2fr) minmax(0,1fr) 80px 90px"
                                                        @click="handleSubrowClick($event, car)">
                                                        <span
                                                            class="text-[10px] text-gray-400 dark:text-gray-500 text-center">{{
                                                                action.n }}</span>
                                                        <span class="text-xs text-gray-600 dark:text-gray-300 truncate"
                                                            :title="action.action">{{ action.action }}</span>
                                                        <div class="flex items-center gap-1.5 min-w-0">
                                                            <span v-if="action.initials"
                                                                class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-semibold flex-shrink-0"
                                                                :class="getAvatarColor(action.n)"
                                                                :title="action.owner ?? ''">
                                                                {{ action.initials }}
                                                            </span>
                                                            <span
                                                                class="text-xs text-gray-500 dark:text-gray-400 truncate">{{
                                                                    action.owner ?? '—' }}</span>
                                                        </div>
                                                        <div>
                                                            <span v-if="!action.timeline"
                                                                class="text-[10px] text-gray-300 dark:text-gray-600 italic">—</span>
                                                            <span v-else-if="isOverdue(action.timeline, action.status)"
                                                                class="inline-flex items-center gap-1 text-red-600 dark:text-red-400 text-[10px] font-medium">
                                                                <svg class="w-3 h-3 flex-shrink-0" fill="none"
                                                                    viewBox="0 0 24 24" stroke-width="2"
                                                                    stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                                                </svg>
                                                                {{ formatDate(action.timeline) }}
                                                            </span>
                                                            <span v-else
                                                                class="text-[10px] text-gray-500 dark:text-gray-400">{{
                                                                    formatDate(action.timeline) }}</span>
                                                        </div>
                                                        <span class="status-pill text-[10px]"
                                                            :class="getPill(action.status)">{{ getLabel(action.status)
                                                            }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer with pagination -->
                        <div v-if="!isLoading && totalCarsForTab > 0"
                            class="px-5 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-4">
                            <span class="text-xs text-gray-400 dark:text-gray-500 flex-shrink-0">
                                Showing {{ ((currentPage - 1) * 10) + 1 }}–{{ Math.min(currentPage * 10,
                                    totalCarsForTab) }} of {{
                                    totalCarsForTab }}
                            </span>

                            <!-- Pagination controls -->
                            <div class="flex items-center gap-1">
                                <!-- Prev -->
                                <button type="button"
                                    class="inline-flex items-center justify-center w-7 h-7 rounded-md text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                    :disabled="currentPage <= 1" @click="goToPage(currentPage - 1)">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 19.5 8.25 12l7.5-7.5" />
                                    </svg>
                                </button>

                                <!-- Page numbers -->
                                <template v-for="(p, idx) in pageNumbers" :key="idx">
                                    <span v-if="p === '...'"
                                        class="w-7 h-7 inline-flex items-center justify-center text-xs text-gray-400 dark:text-gray-500">…</span>
                                    <button v-else type="button"
                                        class="w-7 h-7 rounded-md text-xs font-medium transition"
                                        :class="p === currentPage
                                            ? 'bg-green-600 text-white'
                                            : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-200'"
                                        @click="goToPage(p as number)">
                                        {{ p }}
                                    </button>
                                </template>

                                <!-- Next -->
                                <button type="button"
                                    class="inline-flex items-center justify-center w-7 h-7 rounded-md text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                    :disabled="currentPage >= totalPages" @click="goToPage(currentPage + 1)">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- ── Source & closure breakdown ──────────────────────── -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-5">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Source & closure
                                breakdown</span>
                            <span
                                class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 rounded-full px-2.5 py-0.5">
                                <i class="ti ti-file-text" aria-hidden="true"></i>
                                Total CARs: <strong>{{ grandTotal }}</strong>
                            </span>
                        </div>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">Based on all CAR records</p>

                        <!-- Summary metrics -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-4">
                            <div
                                class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-3 ring-1 ring-blue-200 dark:ring-blue-800">
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">Total CARs</p>
                                <p class="text-xl font-medium text-blue-600 dark:text-blue-400">{{ grandTotal }}</p>
                                <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">All records</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-3">
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">Not closed</p>
                                <p class="text-xl font-medium text-gray-700 dark:text-gray-200">{{ allNotClosed }}</p>
                                <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">{{ pct(allNotClosed,
                                    grandTotal) }}% of total
                                </p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-3">
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">Closed</p>
                                <p class="text-xl font-medium text-green-600 dark:text-green-400">{{ allClosed }}</p>
                                <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">{{ pct(allClosed,
                                    grandTotal) }}% of total
                                </p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-3">
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">Open</p>
                                <p class="text-xl font-medium text-gray-500 dark:text-gray-400">{{ allOpen }}</p>
                                <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">{{ pct(allOpen,
                                    grandTotal) }}% of total</p>
                            </div>
                        </div>

                        <!-- Source cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Internal -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span
                                        class="flex items-center gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-200">
                                        <span
                                            class="w-2 h-2 rounded-full bg-blue-600 dark:bg-blue-400 flex-shrink-0"></span>
                                        Internal audit
                                    </span>
                                    <span class="text-lg font-medium text-blue-600 dark:text-blue-400">
                                        {{ pct(sourceBreakdownProp.internal.closed, internalTotal) }}%
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2">{{ internalTotal }} records
                                </p>
                                <div class="h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden mb-3">
                                    <div class="h-full bg-blue-600 dark:bg-blue-400 rounded-full transition-all"
                                        :style="{ width: pct(sourceBreakdownProp.internal.closed, internalTotal) + '%' }">
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="row in sourceRows('internal')" :key="row.key"
                                        class="flex items-center justify-between gap-2">
                                        <span
                                            class="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 min-w-0 shrink">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                :style="{ background: row.color }"></span>
                                            <span class="truncate">{{ row.label }}</span>
                                        </span>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <div
                                                class="w-10 h-1 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full"
                                                    :style="{ width: pct(row.value, internalTotal) + '%', background: row.color }">
                                                </div>
                                            </div>
                                            <span
                                                class="text-[11px] font-medium text-gray-700 dark:text-gray-200 w-4 text-right tabular-nums">{{
                                                    row.value }}</span>
                                            <span
                                                class="text-[10px] text-gray-400 dark:text-gray-500 w-6 text-right tabular-nums">{{
                                                    pct(row.value, internalTotal) }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- External -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span
                                        class="flex items-center gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-200">
                                        <span class="w-2 h-2 rounded-full flex-shrink-0"
                                            style="background:#BA7517"></span>
                                        External audit
                                    </span>
                                    <span class="text-lg font-medium" style="color:#BA7517">
                                        {{ pct(sourceBreakdownProp.external.closed, externalTotal) }}%
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2">{{ externalTotal }} records
                                </p>
                                <div class="h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden mb-3">
                                    <div class="h-full rounded-full transition-all"
                                        :style="{ width: pct(sourceBreakdownProp.external.closed, externalTotal) + '%', background: '#BA7517' }">
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="row in sourceRows('external')" :key="row.key"
                                        class="flex items-center justify-between gap-2">
                                        <span
                                            class="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 min-w-0 shrink">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                :style="{ background: row.color }"></span>
                                            <span class="truncate">{{ row.label }}</span>
                                        </span>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <div
                                                class="w-10 h-1 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full"
                                                    :style="{ width: pct(row.value, externalTotal) + '%', background: row.color }">
                                                </div>
                                            </div>
                                            <span
                                                class="text-[11px] font-medium text-gray-700 dark:text-gray-200 w-4 text-right tabular-nums">{{
                                                    row.value }}</span>
                                            <span
                                                class="text-[10px] text-gray-400 dark:text-gray-500 w-6 text-right tabular-nums">{{
                                                    pct(row.value, externalTotal) }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Trend chart ─────────────────────────────────────── -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-5">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Monthly CAR
                                trend</span>
                            <div class="flex items-center gap-4 text-xs text-gray-400 dark:text-gray-500">
                                <span class="flex items-center gap-1.5"><span
                                        class="w-2.5 h-2.5 rounded-sm bg-[#97c459]"></span>Closed</span>
                                <span class="flex items-center gap-1.5"><span
                                        class="w-2.5 h-2.5 rounded-sm bg-[#85b7eb]"></span>In
                                    Progress</span>
                                <span class="flex items-center gap-1.5"><span
                                        class="w-2.5 h-2.5 rounded-sm bg-[#f09595]"></span>Escalated</span>
                            </div>
                        </div>
                        <div class="relative w-full h-44">
                            <canvas ref="trendChartRef" role="img" aria-label="Monthly CAR trend stacked bar chart">
                                Monthly trend for corrective action requests.
                            </canvas>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN -->
                <div class="space-y-4 min-w-0">

                    <!-- ── My Actions ─────────────────────────────────────── -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">My actions</span>
                            <a :href="myActions.index().url"
                                class="text-xs text-gray-400 dark:text-gray-500 hover:text-green-600 dark:hover:text-green-400 flex items-center gap-1 transition">
                                View all
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        </div>
                        <div v-if="myActionsData.length === 0"
                            class="text-center py-6 text-xs text-gray-400 dark:text-gray-500 italic">
                            No actions assigned to you.
                        </div>
                        <div v-else class="space-y-2">
                            <div v-for="action in myActionsData.slice(0, 5)" :key="action.id"
                                class="rounded-lg p-3 cursor-pointer transition-opacity hover:opacity-80 border-l-4"
                                :class="{
                                    'bg-red-50 dark:bg-red-950/20 border-l-red-400': resolvedStatus(action.status, action.timeline).pill === 'pill-escalated',
                                    'bg-green-50 dark:bg-green-950/20 border-l-green-400': action.status === 'completed',
                                    'bg-blue-50 dark:bg-blue-950/20 border-l-blue-400': action.status === 'in-progress' && !isOverdue(action.timeline, action.status),
                                    'bg-gray-50 dark:bg-gray-800/50 border-l-gray-300': action.status === 'open',
                                }" @click="goToAction(action.car_id)">
                                <div class="text-[10px] font-mono text-gray-400 dark:text-gray-500 mb-1">{{
                                    action.car_no }}</div>
                                <div
                                    class="text-xs font-medium text-gray-700 dark:text-gray-200 leading-snug line-clamp-2 mb-2">
                                    {{
                                        action.action }}</div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] flex items-center gap-1"
                                        :class="isOverdue(action.timeline, action.status) ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                        {{ action.timeline ?? 'No date' }}
                                    </span>
                                    <span class="status-pill text-[10px]"
                                        :class="resolvedStatus(action.status, action.timeline).pill">
                                        {{ resolvedStatus(action.status, action.timeline).label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Status donut ───────────────────────────────────── -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-4">
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-3">Status breakdown</div>
                        <div class="relative w-full h-36">
                            <canvas ref="donutChartRef" role="img"
                                aria-label="Donut chart showing CAR status breakdown">
                                Status breakdown of corrective action requests.
                            </canvas>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-3 gap-y-1.5">
                            <span v-for="s in donutLegend" :key="s.key"
                                class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0"
                                    :style="{ background: getHex(s.key) }"></span>
                                {{ s.label }}
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ s.count }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- ── Activity feed ──────────────────────────────────── -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl p-4">
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-3">Recent activity</div>
                        <div v-if="activities.length === 0"
                            class="text-center py-4 text-xs text-gray-400 dark:text-gray-500 italic">
                            No recent activity.
                        </div>
                        <div v-else class="space-y-0 divide-y divide-gray-50 dark:divide-gray-800">
                            <div v-for="act in activities.slice(0, 6)" :key="act.id"
                                class="flex items-start gap-2.5 py-2.5">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 text-sm"
                                    :class="{
                                        'bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400': act.type === 'closed',
                                        'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400': act.type === 'escalated' || act.type === 'overdue',
                                        'bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400': act.type === 'created' || act.type === 'updated',
                                        'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400': act.type === 'cancelled',
                                    }">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                        stroke="currentColor">
                                        <path v-if="act.type === 'closed'" stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        <path v-else-if="act.type === 'escalated' || act.type === 'overdue'"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                        <path v-else-if="act.type === 'created'" stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        <path v-else stroke-linecap="round" stroke-linejoin="round"
                                            d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs text-gray-700 dark:text-gray-200 font-medium leading-snug">{{
                                        act.description }}
                                    </div>
                                    <div class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">{{ act.created_at
                                        }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AppLayout>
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

.ava-green {
    background: #c0dd97;
    color: #27500a;
}

.ava-blue {
    background: #b5d4f4;
    color: #0c447c;
}

.ava-coral {
    background: #f5c4b3;
    color: #712b13;
}

.ava-amber {
    background: #fac775;
    color: #633806;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>