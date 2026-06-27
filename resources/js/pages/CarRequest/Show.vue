<script setup lang="ts">
import { computed } from 'vue';

import { Head, router } from '@inertiajs/vue3';

import ScrollToTop from '@/components/ScrollToTop.vue';
import { useCan } from '@/composables/useCan';
import { getFullName, getInitials } from '@/composables/useInitials';
import AppLayout from '@/layouts/AppLayout.vue';
import carRequests from '@/routes/car-requests';
import myActions from '@/routes/my-actions';
import { type BreadcrumbItem } from '@/types';
import { type CarRequest } from '@/types/car-requests';



const props = defineProps<{
    carRequest: CarRequest,
    backUrl?: string,
}>();
const can = useCan();

const breadcrumbs: BreadcrumbItem[] = [
    !can("viewCarRequests") || props.backUrl === myActions.index().url
        ? { title: 'My Actions', href: myActions.index().url }
        : { title: 'CAR Requests', href: carRequests.index().url },
    { title: `CAR-${props.carRequest.car_no}`, href: '#' },
];

const car = computed(() => props.carRequest);

const editRoute = computed(() =>
    props.backUrl === myActions.index().url
        ? myActions.edit(car.value.id).url
        : carRequests.edit(car.value.id).url
);

const statusConfig = computed(() => {
    const map: Record<string, { label: string; dot: string; badge: string; bar: string }> = {
        'open': { label: 'Open', dot: 'bg-gray-400', badge: 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600', bar: 'bg-gray-300 dark:bg-gray-600' },
        'in-progress': { label: 'In Progress', dot: 'bg-blue-500', badge: 'bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-700', bar: 'bg-blue-500' },
        'escalated': { label: 'Escalated', dot: 'bg-red-500 animate-pulse', badge: 'bg-red-50 dark:bg-red-900/40 text-red-700 dark:text-red-300 border-red-300 dark:border-red-700', bar: 'bg-red-500' },
        'closed': { label: 'Closed', dot: 'bg-green-500', badge: 'bg-green-50 dark:bg-green-900/40 text-green-700 dark:text-green-400 border-green-200 dark:border-green-700', bar: 'bg-green-500' },
        'cancel': { label: 'Cancelled', dot: 'bg-gray-400', badge: 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 border-gray-300 dark:border-gray-600', bar: 'bg-gray-400' },
    };
    return map[car.value.status.trim()] ?? map['open'];
});

const caStatusCls = (status: string) => ({
    'in-progress': 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-700',
    'completed': 'bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 border-green-200 dark:border-green-700',
    'overdue': 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-300 border-red-200 dark:border-red-700',
}[status] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-600');

const caStatusLabel = (status: string) => ({
    'in-progress': 'In Progress',
    'completed': 'Completed',
    'overdue': 'Overdue',
    'open': 'Open',
}[status] ?? status);

const fmt = (val?: string | null) =>
    val ? new Date(val).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) : '—';

const fmtCat = (val?: string) =>
    val ? val.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : '—';

const isExternal = computed(() => car.value.source === 'external');
const isInternal = computed(() => car.value.source === 'internal');
const correctiveActions = computed(() => car.value.corrective_actions ?? []);
const followUps = computed(() => car.value.follow_ups ?? []);

// Mirrors escalatedFlags in useCarRequestForm:
// a follow-up is escalated if the 3 entries immediately before it are all 'outstanding'
const escalatedFlags = computed(() =>
    followUps.value.map((_, i) => {
        if (i < 3) return false;
        return followUps.value.slice(i - 3, i).every(f => f.status === 'outstanding');
    })
);
const isEscalated = (index: number): boolean => escalatedFlags.value[index] ?? false;
</script>

<template>

    <Head :title="`CAR-${car.car_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs" class="mb-20">
        <div class="max-w-5xl mx-auto px-4 py-6 space-y-5">

            <!-- ── Header ─────────────────────────────────────────────── -->
            <div
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="h-1 w-full" :class="statusConfig.bar"></div>

                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-start gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-3">
                            <h1 class="text-xl font-bold tracking-tight font-mono text-gray-900 dark:text-gray-50">
                                CAR-{{ car.car_no }}
                            </h1>
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border"
                                :class="statusConfig.badge">
                                <span class="w-1.5 h-1.5 rounded-full" :class="statusConfig.dot"></span>
                                {{ statusConfig.label }}
                            </span>
                        </div>

                        <p v-if="car.findings"
                            class="mt-2 text-sm text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">
                            {{ car.findings }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-gray-400 dark:text-gray-500">
                            <span>Date Issued: <strong class="text-gray-600 dark:text-gray-300">{{ fmt(car.date_issued)
                            }}</strong></span>
                            <span>Incident: <strong class="text-gray-600 dark:text-gray-300">{{ fmt(car.date_incident)
                            }}</strong></span>
                            <span>Category: <strong class="text-gray-600 dark:text-gray-300">{{ fmtCat(car.category)
                            }}</strong></span>
                            <span>Source: <strong class="text-gray-600 dark:text-gray-300 capitalize">{{ car.source
                            }}</strong></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            v-if="(can('updateCarRequests') || can('updateMyActions')) && !['closed', 'cancel'].includes(car.status.trim())"
                            type="button" @click="router.get(editRoute)"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-green-600 hover:bg-green-700 rounded-lg transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                            </svg>
                            Edit
                        </button>
                        <button type="button" @click="router.get(props.backUrl ?? carRequests.index().url)"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                            </svg>
                            Back
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── I. Category ──────────────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">I.
                        Category</h2>
                </div>
                <div class="p-5">
                    <span
                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                        {{ fmtCat(car.category) }}
                    </span>
                </div>
            </section>

            <!-- ── II. Details ──────────────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">II.
                        Details</h2>
                </div>
                <div class="p-5">
                    <div
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium mb-5
                        bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-700">
                        {{ isExternal ? 'External Source' : 'Internal Source' }}
                    </div>

                    <div v-if="isExternal" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Customer / Supplier
                                Name</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ car.customer_supplier || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Contact Details</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ car.contact || '—' }}</p>
                        </div>
                    </div>

                    <div v-else-if="isInternal" class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Process / Function</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ car.process_function || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">ISO Clause No.</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ car.iso_clause_no || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Classification</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ car.classification || '—' }}</p>
                        </div>
                    </div>

                    <div class="mt-5 pt-5 border-t border-gray-100 dark:border-gray-800">
                        <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Date of Incident</p>
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ fmt(car.date_incident) }}</p>
                    </div>
                </div>
            </section>

            <!-- ── III. Findings ────────────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">III.
                        Summary of Findings / Non-Conformance</h2>
                </div>
                <div class="p-5">
                    <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">{{
                        car.findings || '—' }}</p>
                </div>
            </section>

            <!-- ── IV. Immediate Actions ────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">IV.
                        Immediate Actions Taken</h2>
                </div>
                <div class="p-5">
                    <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">{{
                        car.immediate_action || '—' }}</p>
                </div>
            </section>

            <!-- ── V. Root Cause ────────────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">V. Root
                        Cause Analysis</h2>
                </div>
                <div class="p-5">
                    <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">{{
                        car.root_cause || '—' }}</p>
                </div>
            </section>

            <!-- ── VI. Corrective Actions ───────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div
                    class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 flex items-center justify-between">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">VI.
                        Corrective Action/s</h2>
                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ correctiveActions.length }} {{
                        correctiveActions.length === 1 ? 'entry' : 'entries' }}</span>
                </div>
                <div class="p-5">
                    <p v-if="correctiveActions.length === 0" class="text-sm text-gray-400 dark:text-gray-500 italic">No
                        corrective actions recorded.</p>
                    <div v-else class="space-y-3">
                        <div v-for="(row, index) in correctiveActions" :key="row.id"
                            class="relative border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50/40 dark:bg-gray-800/20">

                            <span
                                class="absolute -top-2.5 left-4 bg-white dark:bg-gray-900 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-full">
                                #{{ index + 1 }}
                            </span>

                            <div class="absolute top-3 right-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                    :class="caStatusCls(row.status)">
                                    {{ caStatusLabel(row.status) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pr-28 mt-1">
                                <div class="sm:col-span-3">
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Corrective
                                        Action</p>
                                    <p
                                        class="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-wrap leading-relaxed">
                                        {{ row.action || '—' }}</p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Timeline Date
                                    </p>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ fmt(row.timeline) }}</p>
                                </div>

                                <div>
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Action Owner
                                    </p>
                                    <div v-if="row.action_owner" class="flex items-center gap-2">
                                        <span
                                            class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-semibold shrink-0 bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">
                                            {{ getInitials(row.action_owner) }}
                                        </span>
                                        <span class="text-sm text-gray-700 dark:text-gray-300">
                                            {{ getFullName(row.action_owner) }}
                                        </span>
                                    </div>
                                    <p v-else class="text-sm text-gray-400 dark:text-gray-500">—</p>
                                </div>
                                <div class="sm:col-span-3">
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Remarks</p>
                                    <p
                                        class="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-wrap leading-relaxed">
                                        {{ row.remarks || '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── VII. Follow-ups ──────────────────────────────────────── -->
            <section
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
                <div
                    class="px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 flex items-center justify-between">
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest">VII.
                        Follow-up on Corrective Action/s Taken</h2>
                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ followUps.length }} {{ followUps.length
                        === 1 ? 'entry' : 'entries' }}</span>
                </div>
                <div class="p-5">
                    <p v-if="followUps.length === 0" class="text-sm text-gray-400 dark:text-gray-500 italic">No
                        follow-ups recorded.</p>
                    <div v-else class="space-y-3">
                        <div v-for="(row, index) in followUps" :key="row.id ?? index"
                            class="relative border rounded-lg p-4 transition-colors" :class="isEscalated(index)
                                ? 'border-[1.5px] border-red-400 bg-red-50 dark:bg-red-950/20'
                                : 'border-gray-200 dark:border-gray-700'">

                            <span class="absolute -top-2.5 left-4 px-2 text-xs font-medium border rounded-full"
                                :class="isEscalated(index)
                                    ? 'bg-red-500 text-white border-red-500'
                                    : 'bg-white dark:bg-gray-900 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700'">
                                #{{ index + 1 }}<template v-if="isEscalated(index)"> — Escalated</template>
                            </span>

                            <div class="absolute top-3 right-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                    :class="row.status === 'closed'
                                        ? 'bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 border-green-200 dark:border-green-700'
                                        : 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700'">
                                    {{ row.status === 'closed' ? 'Closed' : 'Outstanding' }}
                                </span>
                            </div>

                            <div v-if="isEscalated(index)"
                                class="mt-2 mb-4 flex items-center gap-2 bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 rounded-md px-3 py-2 text-xs font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-4 h-4 shrink-0 text-red-600 dark:text-red-400" fill="none"
                                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                Auto-escalated — 3 prior follow-ups remained unresolved.
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pr-28 mt-2">
                                <div>
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Follow-up Date
                                    </p>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ fmt(row.follow_up_date) }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Findings</p>
                                    <p
                                        class="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-wrap leading-relaxed">
                                        {{ row.findings || '—'
                                        }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">Verified by</p>
                                    <div v-if="row.verified_by"
                                        class="flex items-center gap-2 h-[34px] border border-gray-200 dark:border-gray-700 rounded-lg px-3 bg-gray-50 dark:bg-gray-800/50">
                                        <span
                                            class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-semibold shrink-0"
                                            :class="isEscalated(index)
                                                ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                                                : 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'">
                                            {{ getInitials(row.verified_by) }}
                                        </span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300 truncate">{{
                                            getFullName(row.verified_by) }}</span>
                                    </div>
                                    <p v-else class="text-sm text-gray-400 dark:text-gray-500">—</p>
                                </div>
                            </div>

                            <div v-if="row.status === 'outstanding' && row.set_new_date"
                                class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/40">
                                <p class="text-xs font-medium text-gray-400 dark:text-gray-500 mb-1">New Date Set</p>
                                <p class="text-sm text-amber-600 dark:text-amber-400 font-medium">{{
                                    fmt(row.set_new_date) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>

        <ScrollToTop />
    </AppLayout>
</template>