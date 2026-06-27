<script setup lang="ts">
import { computed, ref } from 'vue';

import { Head, router, usePage } from '@inertiajs/vue3';

import EmployeeSearchDropdown from '@/components/EmployeeSearchDropdown.vue';
import FormActions from '@/components/FormActions.vue';
import FormDatePicker from '@/components/FormDatePicker.vue';
import FormSection from '@/components/FormSection.vue';
import FormSelect from '@/components/FormSelect.vue';
import CategorySelect from '@/components/FormSelectWithOthers.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import { toCalendarDateOrUndefined, useCarRequestForm } from '@/composables/useCarRequestForm';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import carRequests from '@/routes/car-requests';
import { type BreadcrumbItem } from '@/types';
import { type CarRequest, type Employee } from '@/types/car-requests';

import { getLocalTimeZone, today } from '@internationalized/date';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CAR Requests', href: dashboard().url },
];

const page = usePage();
const carRequest = (page.props as { carRequest?: CarRequest | null }).carRequest ?? null;
const mode = computed(() => (carRequest ? 'edit' : 'create'));
const employees = (page.props as { employees?: Employee[] }).employees ?? [];

const {
    form, categoryOptions, showOtherInput, isExternal, isInternal,
    dateOfIncident, dateIssued,
    carRequestStatus, isCarLocked, cancelCar, closeCar,
    addCorrectiveAction, removeCorrectiveAction, originalCorrectiveActionStatus, canRemoveCorrectiveAction, allCorrectiveActionsCompleted, correctiveActionsHasOverdue,
    addFollowUp, removeFollowUp, isEscalated, canAddFollowUp, isNewDatePassed, isTimelinePassed, canRemoveFollowUp, getMinFollowUpDate,
    validate,
} = useCarRequestForm(carRequest, employees);

const scrollToFirstError = () => {
    setTimeout(() => {
        const firstError = document.querySelector('[data-error="true"]');
        firstError?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 50);
};

const submit = () => {
    if (!validate()) {
        scrollToFirstError();
        return;
    }

    const payload = {
        ...form.data(),
        carStatus: form.carStatus,
        correctiveActions: form.correctiveActions.map(row => ({
            id: row.id,
            correctiveAction: row.correctiveAction,
            actionOwner: row.actionOwner.id,
            timelineDate: row.timelineDate,
            status: row.status,
            remarks: row.remarks ?? '',
        })),
        followUps: form.followUps.map(row => ({
            id: row.id,
            follow_up_date: row.followUpDate,
            findings: row.findings,
            verified_by: (page.props as any).auth?.user?.id,
            status: row.carStatus,
            set_new_date: row.carStatus === 'outstanding' ? row.newDate : null,
        })),
    };

    if (mode.value === 'create') form.transform(() => payload).post(carRequests.index().url);
    else if (carRequest) form.transform(() => payload).put(carRequests.update(carRequest.id).url);
};

const discarding = ref(false);
const goBack = () => {
    if (discarding.value) return;
    discarding.value = true;
    const backUrl = (page.props as { backUrl?: string }).backUrl ?? carRequests.index().url;
    router.visit(backUrl, { onFinish: () => (discarding.value = false) });
};

const hasChanges = computed(() => form.isDirty);

const showCancelConfirm = ref(false);
const showCloseConfirm = ref(false);

const confirmCancel = () => {
    cancelCar();
    showCancelConfirm.value = false;
    submit();
};

const confirmClose = () => {
    closeCar();
    showCloseConfirm.value = false;
    submit();
};
</script>

<template>

    <Head :title="mode === 'create' ? 'Create CAR Request' : 'Edit CAR Request'" />

    <AppLayout :breadcrumbs="breadcrumbs" class="mb-20">
        <form @submit.prevent="submit">

            <FormActions :mode="mode" :form="form" :go-back="goBack" :discarding="discarding" :has-changes="hasChanges"
                :name="mode === 'create' ? 'Create CAR' : 'CAR-' + carRequest?.car_no" />

            <div class="p-6 space-y-8">

                <!-- ── CAR Status Banner (edit mode only) ─────────────────── -->
                <div v-if="mode === 'edit'" class="flex flex-wrap items-center gap-3 p-3 rounded-lg border" :class="{
                    'border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/40': carRequestStatus === 'open',
                    'border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/30': carRequestStatus === 'in-progress',
                    'border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/20': carRequestStatus === 'escalated',
                    'border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-950/20': carRequestStatus === 'closed',
                    'border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-800': carRequestStatus === 'cancel',
                }">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">CAR
                        Status</span>

                    <!-- Open -->
                    <template v-if="carRequestStatus === 'open'">
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-500"></span>Open
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500 italic">
                            Status updates automatically when corrective action timelines are added.
                        </span>
                        <div class="ml-auto flex items-center gap-2">
                            <button type="button" @click="showCancelConfirm = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-600 dark:text-red-400 border border-red-300 dark:border-red-700 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-lg transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                Cancel CAR
                            </button>
                        </div>
                    </template>

                    <!-- In Progress -->
                    <template v-else-if="carRequestStatus === 'in-progress'">
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>In Progress
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 italic">Corrective actions are
                            underway.</span>
                        <div class="ml-auto flex items-center gap-2">
                            <!-- Disabled state with explanation -->
                            <template v-if="!allCorrectiveActionsCompleted || correctiveActionsHasOverdue">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-400 dark:text-gray-500 border border-gray-200 dark:border-gray-700 rounded-lg cursor-not-allowed bg-gray-50 dark:bg-gray-800/50"
                                    title="All corrective actions must be completed before closing">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                    Close CAR
                                </span>
                                <span class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none"
                                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                    </svg>
                                    Mark all actions <strong class="font-semibold mx-0.5">Completed</strong> or close
                                    via a follow-up.
                                </span>
                            </template>

                            <!-- Active close button — only when all completed -->
                            <button v-else type="button" @click="showCloseConfirm = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-green-600 hover:bg-green-700 rounded-lg transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                Close CAR
                            </button>
                        </div>
                    </template>

                    <!-- Escalated -->
                    <template v-else-if="carRequestStatus === 'escalated'">
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300 border border-red-300 dark:border-red-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>Escalated
                        </span>
                        <span class="text-xs text-amber-600 dark:text-amber-400 italic">
                            Auto-escalated due to 4+ unresolved follow-ups. Cannot cancel — resolve follow-ups to
                            proceed.
                        </span>
                    </template>

                    <!-- Closed -->
                    <template v-else-if="carRequestStatus === 'closed'">
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Closed
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500 italic">This CAR is closed. No further
                            edits are allowed.</span>
                    </template>

                    <!-- Cancelled -->
                    <template v-else-if="carRequestStatus === 'cancel'">
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 border border-gray-300 dark:border-gray-600 line-through">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Cancelled
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500 italic">This CAR has been cancelled and
                            cannot be edited.</span>
                    </template>
                </div>

                <!-- ── Cancel Confirmation Dialog ──────────────────────────── -->
                <div v-if="showCancelConfirm"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm h-full">
                    <div
                        class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-6 w-full max-w-sm mx-4">
                        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-2">Cancel this CAR?</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
                            This action cannot be undone. The CAR will be marked as cancelled and no further edits will
                            be allowed.
                        </p>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showCancelConfirm = false"
                                class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                Keep CAR
                            </button>
                            <button type="button" @click="confirmCancel"
                                class="px-4 py-2 text-sm font-medium text-white bg-red-500 hover:bg-red-600 rounded-lg transition">
                                Yes, Cancel CAR
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── Close Confirmation Dialog ───────────────────────────── -->
                <div v-if="showCloseConfirm"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm h-full">
                    <div
                        class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl p-6 w-full max-w-sm mx-4">
                        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-2">Close this CAR?</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
                            This will mark the CAR as closed. No further edits will be allowed after closing.
                        </p>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showCloseConfirm = false"
                                class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                Keep Open
                            </button>
                            <button type="button" @click="confirmClose"
                                class="px-4 py-2 text-sm font-medium text-white bg-green-600 hover:bg-green-700 rounded-lg transition">
                                Yes, Close CAR
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ── Date Issued ─────────────────────────────────────────── -->
                <div class="w-72">
                    <FormDatePicker v-model="dateIssued" label="Date Issued" placeholder="Select date issued"
                        :disabled="isCarLocked" label-class="text-gray-700 dark:text-gray-200"
                        button-class="w-full border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed"
                        :error="form.errors.dateIssued" />
                </div>

                <!-- ── I. Category ─────────────────────────────────────────── -->
                <div>
                    <div class="flex items-center gap-3 mb-5">
                        <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 whitespace-nowrap">I. Category
                        </h2>
                        <div class="flex-1 h-px bg-gray-200 dark:bg-gray-700"></div>
                    </div>
                    <div class="space-y-4">
                        <CategorySelect v-model="form.category" :options="categoryOptions" :disabled="isCarLocked"
                            :error="form.errors.category" />
                        <Transition enter-active-class="transition duration-200 ease-out"
                            enter-from-class="opacity-0 -translate-y-1" enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition duration-150 ease-in"
                            leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 -translate-y-1">
                            <div v-if="showOtherInput">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                    Please specify <span class="text-red-500">*</span>
                                </label>
                                <input v-model="form.categoryOther" type="text" placeholder="Enter category name"
                                    :disabled="isCarLocked"
                                    class="w-72 border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                    :class="form.errors.categoryOther
                                        ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-700'" />
                                <p v-if="form.errors.categoryOther" data-error="true"
                                    class="mt-1.5 text-xs text-red-500">
                                    {{ form.errors.categoryOther }}
                                </p>
                            </div>
                        </Transition>
                    </div>
                </div>

                <!-- ── II. Details ─────────────────────────────────────────── -->
                <div>
                    <div class="flex items-center gap-3 mb-5">
                        <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 whitespace-nowrap">II. Details
                        </h2>
                        <div class="flex-1 h-px bg-gray-200 dark:bg-gray-700"></div>
                    </div>

                    <!-- Source tabs -->
                    <div class="flex gap-0 border-b border-gray-200 dark:border-gray-700 mb-5">
                        <button type="button" @click="!isCarLocked && !isInternal && (form.source = 'external')"
                            :disabled="isCarLocked || isInternal"
                            class="px-4 py-2.5 text-sm font-medium transition-colors focus:outline-none -mb-px disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="isExternal
                                ? 'text-green-600 dark:text-green-400 border-b-2 border-green-500 dark:border-green-400'
                                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'">
                            External Source
                        </button>
                        <button type="button" @click="!isCarLocked && !isExternal && (form.source = 'internal')"
                            :disabled="isCarLocked || isExternal"
                            class="px-4 py-2.5 text-sm font-medium transition-colors focus:outline-none -mb-px disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="isInternal
                                ? 'text-green-600 dark:text-green-400 border-b-2 border-green-500 dark:border-green-400'
                                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'">
                            Internal Source
                        </button>
                    </div>

                    <!-- External Fields -->
                    <div v-show="isExternal"
                        class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5 transition-opacity duration-200"
                        :class="isExternal ? 'opacity-100' : 'opacity-0'">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                Customer / Supplier Name <span class="text-red-500">*</span>
                            </label>
                            <input v-model="form.customerName" type="text" placeholder="Enter name"
                                :disabled="isCarLocked"
                                class="w-full border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="form.errors.customerName ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-700'" />
                            <p v-if="form.errors.customerName" data-error="true" class="mt-1.5 text-xs text-red-500">{{
                                form.errors.customerName }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                Contact Details <span class="text-red-500">*</span>
                            </label>
                            <input v-model="form.contactDetails" type="text" placeholder="Enter contact details"
                                :disabled="isCarLocked"
                                class="w-full border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="form.errors.contactDetails ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-700'" />
                            <p v-if="form.errors.contactDetails" data-error="true" class="mt-1.5 text-xs text-red-500">
                                {{
                                    form.errors.contactDetails }}</p>
                        </div>
                    </div>

                    <!-- Internal Fields -->
                    <div v-show="isInternal"
                        class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5 transition-opacity duration-200"
                        :class="isInternal ? 'opacity-100' : 'opacity-0'">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                Process / Function <span class="text-red-500">*</span>
                            </label>
                            <input v-model="form.processFunction" type="text" placeholder="Enter process or function"
                                :disabled="isCarLocked"
                                class="w-full border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="form.errors.processFunction ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-700'" />
                            <p v-if="form.errors.processFunction" data-error="true" class="mt-1.5 text-xs text-red-500">
                                {{
                                    form.errors.processFunction }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                ISO Clause No. <span class="text-red-500">*</span>
                            </label>
                            <input v-model="form.isoClauseNo" type="text" placeholder="Enter ISO Clause No."
                                :disabled="isCarLocked"
                                class="w-full border rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="form.errors.isoClauseNo ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-700'" />
                            <p v-if="form.errors.isoClauseNo" data-error="true" class="mt-1.5 text-xs text-red-500">{{
                                form.errors.isoClauseNo }}</p>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Classification</label>
                            <div class="relative">
                                <select v-model="form.classification" disabled
                                    class="w-full appearance-none bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2.5 text-sm text-gray-500 dark:text-gray-400 pr-9 cursor-not-allowed focus:outline-none">
                                    <option value="Non-Conformity">Non-Conformity</option>
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-600"
                                    fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 w-72">
                        <FormDatePicker v-model="dateOfIncident" label="Date of Incident"
                            placeholder="Select date of incident" :disabled="isCarLocked"
                            label-class="text-gray-700 dark:text-gray-200"
                            button-class="w-full border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2.5 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed"
                            :error="form.errors.dateOfIncident" />
                    </div>
                </div>

                <!-- ── III. Summary ────────────────────────────────────────── -->
                <FormSection title="III. Summary of Findings / Non-Conformance">
                    <FormTextarea v-model="form.summary" label="Summary" placeholder="Enter summary of findings..."
                        :required="true" :disabled="isCarLocked" :error="form.errors.summary" />
                </FormSection>

                <!-- ── IV. Immediate Actions ───────────────────────────────── -->
                <FormSection title="IV. Immediate Actions Taken">
                    <FormTextarea v-model="form.immediateActions" label="Immediate Actions"
                        placeholder="Enter immediate actions taken..." :required="true" :disabled="isCarLocked"
                        :error="form.errors.immediateActions" />
                </FormSection>

                <!-- ── V. Root Cause Analysis ──────────────────────────────── -->
                <FormSection title="V. Root Cause Analysis">
                    <FormTextarea v-model="form.rootCause" label="Root Cause" placeholder="Enter root cause..."
                        :required="true" :disabled="isCarLocked" :error="form.errors.rootCause" />
                </FormSection>

                <!-- ── VI. Corrective Actions ──────────────────────────────── -->
                <FormSection title="VI. Corrective Action/s">
                    <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">
                        Use additional rows as needed. At least one corrective action is recommended.
                    </p>

                    <div class="space-y-3">
                        <div v-for="(row, index) in form.correctiveActions" :key="index"
                            class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 relative">

                            <span
                                class="absolute -top-2.5 left-4 bg-white dark:bg-gray-900 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-full">
                                #{{ index + 1 }}
                            </span>

                            <button
                                v-if="form.correctiveActions.length > 1 && canRemoveCorrectiveAction(row) && !isCarLocked"
                                type="button" @click="removeCorrectiveAction(index)"
                                class="absolute top-3 right-3 text-gray-800 dark:text-gray-600 hover:text-red-500 dark:hover:text-red-400 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="m15 9-6 6" />
                                    <path d="m9 9 6 6" />
                                </svg>
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pr-6">

                                <div class="md:col-span-3">
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                        Corrective Action <span class="text-red-500">*</span>
                                    </label>
                                    <textarea v-model="row.correctiveAction" rows="2"
                                        placeholder="Describe the corrective action..." :disabled="isCarLocked"
                                        class="w-full border rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition resize-none disabled:opacity-50 disabled:cursor-not-allowed"
                                        :class="form.errors[`correctiveActions.${index}.correctiveAction`]
                                            ? 'ring-2 ring-red-500 border-red-400 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-700'" />
                                    <p v-if="form.errors[`correctiveActions.${index}.correctiveAction`]"
                                        data-error="true" class="mt-1 text-xs text-red-500">
                                        {{ form.errors[`correctiveActions.${index}.correctiveAction`] }}
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                        Action Owner <span class="text-red-500">*</span>
                                    </label>
                                    <EmployeeSearchDropdown v-model="row.actionOwner" placeholder="Search employee..."
                                        :disabled="isCarLocked"
                                        :error="form.errors[`correctiveActions.${index}.actionOwner`]" />
                                </div>

                                <div>
                                    <FormDatePicker :model-value="toCalendarDateOrUndefined(row.timelineDate)"
                                        @update:model-value="val => row.timelineDate = val ? val.toString() : undefined"
                                        label="Timeline" placeholder="Select date"
                                        :min-value="today(getLocalTimeZone())"
                                        :disabled="isCarLocked || row.status === 'overdue' || isTimelinePassed(row) || row.status === 'completed'"
                                        label-class="text-xs font-medium text-gray-500 dark:text-gray-400"
                                        button-class="w-full border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed" />
                                </div>

                                <!-- Status — edit mode only -->
                                <div v-if="mode === 'edit'">
                                    <label
                                        class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Status</label>

                                    <template v-if="
                                        row.status === 'overdue' ||
                                        isTimelinePassed(row) ||
                                        (row.status === 'completed' && originalCorrectiveActionStatus.get(row.id) === 'completed')
                                    ">
                                        <div class="flex items-center h-[38px] border rounded-lg px-3 text-xs font-medium"
                                            :class="(row.status === 'overdue' || isTimelinePassed(row))
                                                ? 'border-red-300 bg-red-50 dark:bg-red-950/20 text-red-500'
                                                : 'border-green-300 bg-green-50 dark:bg-green-950/20 text-green-600'">
                                            {{ (row.status === 'overdue' || isTimelinePassed(row)) ? 'Overdue' :
                                                'Completed' }}
                                        </div>
                                    </template>

                                    <template v-else-if="row.timelineDate && row.timelineDate.toString().trim() !== ''">
                                        <FormSelect v-model="row.status" :no-margin="true" trigger-class="w-full"
                                            :disabled="isCarLocked" :options="[
                                                { label: 'In Progress', value: 'in-progress' },
                                                { label: 'Completed', value: 'completed' },
                                            ]" :error="form.errors[`correctiveActions.${index}.status`]" />
                                    </template>

                                    <template v-else>
                                        <div
                                            class="flex items-center h-[38px] border border-gray-200 dark:border-gray-700 rounded-lg px-3 bg-gray-50 dark:bg-gray-800/50 text-xs text-gray-400 dark:text-gray-500 italic">
                                            Set a timeline date to change status
                                        </div>
                                    </template>
                                </div>

                                <!-- Remarks -->
                                <div class="md:col-span-3">
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                                        Remarks
                                    </label>
                                    <textarea v-model="row.remarks" rows="2" placeholder="Add any remarks or notes..."
                                        :disabled="isCarLocked"
                                        class="w-full border rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 placeholder-gray-400 dark:placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition resize-none disabled:opacity-50 disabled:cursor-not-allowed border-gray-300 dark:border-gray-700" />
                                </div>

                            </div>
                        </div>
                    </div>

                    <Button v-if="!isCarLocked" type="button" @click="addCorrectiveAction" variant="custom"
                        class="mt-4 flex items-center gap-2 text-sm font-medium text-white border border-dashed border-green-300 rounded-lg px-4 py-2.5 w-4/5 md:w-[45%]">
                        <CirclePlus :stroke-width="2.25" />
                        Add Corrective Action
                    </Button>
                </FormSection>

                <!-- ── VII. Follow-up ──────────────────────────────────────── -->
                <FormSection title="VII. Follow-up on corrective action/s taken">
                    <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">
                        Add follow-up entries to track the status of corrective actions.
                    </p>

                    <div class="space-y-3">
                        <div v-for="(row, index) in form.followUps" :key="index"
                            class="border rounded-lg p-4 relative transition-colors" :class="isEscalated(index)
                                ? 'border-[1.5px] border-red-400 bg-red-50 dark:bg-red-950/20'
                                : 'border-gray-200 dark:border-gray-700'">

                            <span class="absolute -top-2.5 left-4 px-2 text-xs font-medium border rounded-full"
                                :class="isEscalated(index)
                                    ? 'bg-red-500 text-white border-red-500'
                                    : 'bg-white dark:bg-gray-900 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700'">
                                #{{ index + 1 }}<template v-if="isEscalated(index)"> — Escalated</template>
                            </span>

                            <button v-if="canRemoveFollowUp(row) && !isCarLocked" type="button"
                                @click="removeFollowUp(index)"
                                class="absolute top-3 right-3 text-gray-800 dark:text-gray-600 hover:text-red-500 dark:hover:text-red-400 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="m15 9-6 6" />
                                    <path d="m9 9 6 6" />
                                </svg>
                            </button>

                            <div v-if="isEscalated(index)"
                                class="mt-2 mb-4 flex items-center gap-2 bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 rounded-md px-3 py-2 text-xs font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-4 h-4 shrink-0 text-red-600 dark:text-red-400" fill="none"
                                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                This follow-up has been automatically escalated — 3 prior follow-ups remain unresolved.
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pr-6 mt-2">

                                <div>
                                    <FormDatePicker :model-value="toCalendarDateOrUndefined(row.followUpDate)"
                                        @update:model-value="val => row.followUpDate = val ? val.toString() : undefined"
                                        label="Follow-up Date" placeholder="Select date"
                                        :disabled="isCarLocked || isNewDatePassed(row)"
                                        :min-value="today(getLocalTimeZone())"
                                        label-class="text-xs font-medium text-gray-500 dark:text-gray-400"
                                        button-class="w-full border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed" />
                                </div>

                                <div>
                                    <FormTextarea v-model="row.findings" label="Findings"
                                        placeholder="Indicate proof of effectiveness..." :required="true"
                                        :disabled="isCarLocked || isNewDatePassed(row)" textareaClass="" :rows="2"
                                        :error="form.errors[`followUps.${index}.findings`]" />
                                </div>

                                <div>
                                    <label
                                        class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Verified
                                        by</label>
                                    <div
                                        class="flex items-center gap-2 h-[34px] border border-gray-200 dark:border-gray-700 rounded-lg px-3 bg-gray-50 dark:bg-gray-800/50">
                                        <span
                                            class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-semibold shrink-0"
                                            :class="isEscalated(index)
                                                ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                                                : 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'">
                                            {{ row.verifiedBy.initials }}
                                        </span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300 truncate">{{
                                            row.verifiedBy.name }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Status of CAR -->
                            <div class="mt-3">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">
                                    Status of CAR
                                </label>
                                <div class="flex items-center gap-4 flex-wrap">
                                    <label class="flex items-center gap-2 text-sm cursor-pointer"
                                        :class="(isNewDatePassed(row) || isCarLocked) ? 'text-gray-400 dark:text-gray-600 cursor-not-allowed' : 'text-gray-700 dark:text-gray-300'">
                                        <input type="radio" :name="`carStatus-${index}`" value="closed"
                                            v-model="row.carStatus" :disabled="isNewDatePassed(row) || isCarLocked"
                                            class="accent-green-600 disabled:cursor-not-allowed" />
                                        Closed
                                    </label>
                                    <label class="flex items-center gap-2 text-sm cursor-pointer"
                                        :class="(isNewDatePassed(row) || isCarLocked) ? 'text-gray-400 dark:text-gray-600 cursor-not-allowed' : 'text-gray-700 dark:text-gray-300'">
                                        <input type="radio" :name="`carStatus-${index}`" value="outstanding"
                                            v-model="row.carStatus" :disabled="isNewDatePassed(row) || isCarLocked"
                                            class="accent-green-600 disabled:cursor-not-allowed" />
                                        Outstanding
                                    </label>

                                    <template v-if="row.carStatus === 'outstanding'">
                                        <FormDatePicker :model-value="toCalendarDateOrUndefined(row.newDate)"
                                            @update:model-value="val => row.newDate = val ? val.toString() : undefined"
                                            label="Set New Date" placeholder="Select new date"
                                            :min-value="getMinFollowUpDate(index)"
                                            :disabled="isNewDatePassed(row) || isCarLocked"
                                            label-class="text-xs font-medium text-gray-500 dark:text-gray-400"
                                            button-class="border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition hover:bg-white dark:hover:bg-gray-900 hover:text-gray-700 dark:hover:text-gray-200 disabled:opacity-50 disabled:cursor-not-allowed" />
                                    </template>
                                </div>

                                <!-- ↓ NEW: warn when follow-up is marked closed but corrective actions aren't done -->
                                <div v-if="row.carStatus === 'closed' && !allCorrectiveActionsCompleted"
                                    class="mt-2 flex items-start gap-2 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 rounded-lg px-3 py-2">
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        class="w-3.5 h-3.5 shrink-0 mt-0.5 text-amber-500" fill="none"
                                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                    </svg>
                                    <p class="text-xs text-amber-700 dark:text-amber-400">
                                        This follow-up is marked as closed, but the CAR won't close automatically until
                                        <strong>all corrective actions are completed</strong>. Go to Section VI to
                                        update their status.
                                    </p>
                                </div>

                                <p v-if="isNewDatePassed(row)"
                                    class="mt-1.5 text-xs text-amber-500 dark:text-amber-400">
                                    The follow-up date has passed. This entry is now locked. You can only add new
                                    follow-ups with
                                    updated dates.
                                </p>
                            </div>

                        </div>
                    </div>

                    <Button v-if="!isCarLocked" type="button" @click.prevent="addFollowUp" variant="custom"
                        :disabled="!canAddFollowUp"
                        class="mt-4 flex items-center gap-2 text-sm font-medium text-white border border-dashed border-green-300 rounded-lg px-4 py-2.5 w-4/5 md:w-[45%] disabled:opacity-50 disabled:cursor-not-allowed">
                        <CirclePlus :stroke-width="2.25" />
                        Add Follow-up
                    </Button>
                </FormSection>

            </div>
        </form>

        <ScrollToTop />
    </AppLayout>
</template>