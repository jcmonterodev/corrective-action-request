import { computed, watch } from 'vue';

import { useForm, usePage } from '@inertiajs/vue3';

import { getFullName, getInitials } from '@/composables/useInitials';
import { type ApiFollowUp, type CarRequest, type CorrectiveAction, type Employee, type FollowUp } from '@/types/car-requests';

import { type CalendarDate, getLocalTimeZone, parseAbsolute, parseDate, today } from '@internationalized/date';


const categoryOptions = [
    { label: 'Internal Audit', value: 'internal-audit', source: 'internal' },
    { label: 'External Audit', value: 'external-audit', source: 'external' },
    { label: 'Internal Complaint', value: 'internal-complaint', source: 'internal' },
    { label: 'Customer Complaint', value: 'customer-complaint', source: 'external' },
    { label: 'Customer Audit', value: 'customer-audit', source: 'external' },
    { label: 'Community Concern', value: 'community-concern', source: 'external' },
    { label: 'Quality Rejects', value: 'quality-rejects', source: 'internal' },
    { label: 'Supplier Non-Conformance', value: 'supplier-non-conformance', source: 'external' },
    { label: 'Others', value: 'others', source: 'external' },
];

// ── Date helpers ──────────────────────────────────────────────────────────────

/**
 * Normalises any date string to plain YYYY-MM-DD so parseDate() never
 * sees a full ISO timestamp like "2026-05-31T16:00:00.000000Z".
 */
function toDateString(val: string): string {
    if (!val) return val;
    if (val.includes('T')) {
        // Parse the absolute timestamp in the local timezone, then grab date only
        return parseAbsolute(val, getLocalTimeZone()).toString().split('T')[0];
    }
    return val;
}

export function toCalendarDateOrUndefined(val: string | undefined): CalendarDate | undefined {
    try { return val ? parseDate(toDateString(val)) : undefined; }
    catch { return undefined; }
}

// ── Mappers ───────────────────────────────────────────────────────────────────

function mapFollowUp(f: ApiFollowUp): FollowUp {
    const employee = f.verified_by; // already an Employee object or null

    const name = employee ? getFullName(employee) : '';
    const initials = employee ? getInitials(employee) : '?';

    return {
        id: f.id,
        followUpDate: f.follow_up_date ? toDateString(f.follow_up_date) : today(getLocalTimeZone()).toString(),
        findings: f.findings ?? '',
        verifiedBy: {
            id: employee?.id ?? 0,
            name,
            initials,
        },
        carStatus: f.status ?? 'closed',
        newDate: f.set_new_date ? toDateString(f.set_new_date) : undefined,
    };
}

function mapToForm(carRequest: CarRequest | null, employees: Employee[] = []) {
    if (!carRequest) {
        return {
            dateIssued: '' as string | undefined,
            category: '',
            categoryOther: '',
            source: 'external' as 'external' | 'internal',
            customerName: '',
            contactDetails: '',
            dateOfIncident: '' as string | undefined,
            processFunction: '',
            isoClauseNo: '',
            classification: 'Non-Conformity',
            summary: '',
            immediateActions: '',
            rootCause: '',
            carStatus: 'open' as string,
            correctiveActions: [
                { id: undefined, correctiveAction: '', actionOwner: { id: 0, name: '' }, timelineDate: undefined, status: 'open', remarks: '' },
            ] as CorrectiveAction[],
            followUps: [] as FollowUp[],
        };
    }

    const knownCategoryValues = categoryOptions.map(o => o.value);
    const storedCategory = carRequest.category ?? '';
    const isKnownCategory = knownCategoryValues.includes(storedCategory);

    return {
        dateIssued: carRequest.date_issued ? toDateString(carRequest.date_issued) : '',
        category: isKnownCategory ? carRequest.category : 'others',
        categoryOther: isKnownCategory ? '' : storedCategory,
        source: (carRequest.source ?? 'external') as 'external' | 'internal',
        customerName: carRequest.customer_supplier ?? '',
        contactDetails: carRequest.contact ?? '',
        dateOfIncident: carRequest.date_incident ? toDateString(carRequest.date_incident) : '',
        processFunction: carRequest.process_function ?? '',
        isoClauseNo: carRequest.iso_clause_no ?? '',
        classification: carRequest.classification ?? 'Non-Conformity',
        summary: carRequest.findings ?? '',
        immediateActions: carRequest.immediate_action ?? '',
        rootCause: carRequest.root_cause ?? '',
        carStatus: carRequest.status ?? 'open',
        correctiveActions: (carRequest.corrective_actions ?? []).map(ca => {
            const employee = employees.find(e => e.id === ca.action_owner_id);
            const name = employee ? getFullName(employee) : '';
            return {
                id: ca.id,
                correctiveAction: ca.action ?? '',
                actionOwner: { id: ca.action_owner_id, name },
                timelineDate: ca.timeline ? toDateString(ca.timeline) : undefined,
                status: (ca.status ?? 'open') as 'open' | 'in-progress' | 'completed' | 'overdue',
                remarks: ca.remarks ?? '',
            };
        }) as CorrectiveAction[],
        followUps: (carRequest.follow_ups ?? []).map(f => mapFollowUp(f)),
    };
}

// ── Composable ────────────────────────────────────────────────────────────────

export function useCarRequestForm(carRequest: CarRequest | null, employees: Employee[] = []) {
    const page = usePage();
    const form = useForm(mapToForm(carRequest, employees));


    // ── On load: fix any rows whose timeline has passed but not yet marked overdue ──
    form.correctiveActions.forEach(ca => {
        if (ca.status === 'completed') return;
        if (ca.timelineDate && ca.timelineDate < today(getLocalTimeZone()).toString()) {
            ca.status = 'overdue';
        }
    });

    // ── Date computed refs ────────────────────────────────────────────────────

    const dateIssued = computed<CalendarDate | undefined>({
        get() {
            return form.dateIssued ? parseDate(toDateString(form.dateIssued)) : undefined;
        },
        set(val) { form.dateIssued = val ? val.toString() : undefined; },
    });

    const dateOfIncident = computed<CalendarDate | undefined>({
        get() {
            return form.dateOfIncident ? parseDate(toDateString(form.dateOfIncident)) : undefined;
        },
        set(val) { form.dateOfIncident = val ? val.toString() : undefined; },
    });

    /* ── CAR-level status ─────────────────────────────────────────────── */

    const derivedCarStatus = computed((): string => {
        // Hard locked states — always trust what's saved
        if (form.carStatus === 'cancel') return 'cancel';
        if (form.carStatus === 'closed') return 'closed';

        // Escalated: 4+ outstanding follow-ups
        const outstandingCount = form.followUps.filter(f => f.carStatus === 'outstanding').length;
        if (outstandingCount >= 4) return 'escalated';

        // ❌ Removed: don't auto-derive 'closed' on the client
        // The server handles this after saving — deriving it here
        // causes isCarLocked to fire and disable the form mid-edit

        // In Progress: any corrective action has a timeline date
        const hasAnyTimeline = form.correctiveActions.some(ca => !!ca.timelineDate);
        if (hasAnyTimeline) return 'in-progress';

        return 'open';
    });

    const carRequestStatus = computed(() => derivedCarStatus.value);

    const isCarLocked = computed(() =>
        carRequestStatus.value === 'closed' || carRequestStatus.value === 'cancel'
    );

    const cancelCar = () => {
        form.carStatus = 'cancel';
    };
    const closeCar = () => {
        form.carStatus = 'closed';
    };

    // Keep form.carStatus in sync with derived status so the correct value is submitted
    watch(derivedCarStatus, (val) => {
        if (form.carStatus === 'cancel') return; // never overwrite a manual cancel
        form.carStatus = val;
    }, { immediate: true });

    /* ── Corrective action management ────────────────────────────────── */

    const addCorrectiveAction = () => {
        form.correctiveActions.push({
            id: undefined,
            correctiveAction: '',
            actionOwner: { id: 0, name: '' },
            timelineDate: undefined,
            status: 'open',
            remarks: '',
        });
    };

    const removeCorrectiveAction = (index: number) => {
        if (form.correctiveActions.length > 1) {
            form.correctiveActions.splice(index, 1);
        }
    };

    // Auto-manage corrective action status when timeline date is set or cleared
    watch(
        () => form.correctiveActions.map(ca => ca.timelineDate),
        (newDates, oldDates) => {
            newDates.forEach((date, index) => {
                const row = form.correctiveActions[index];
                if (row.status === 'overdue' || row.status === 'completed') return;

                if (date && !oldDates?.[index]) {
                    row.status = 'in-progress';
                } else if (!date && oldDates?.[index]) {
                    row.status = 'open';
                }
            });
        }
    );

    const originalCorrectiveActionStatus = new Map(
        form.correctiveActions
            .filter(ca => ca.id !== undefined)
            .map(ca => [ca.id, ca.status])
    );

    const isTimelinePassed = (row: CorrectiveAction): boolean => {
        if (!row.timelineDate) return false;
        if (row.status === 'completed') return false;
        return row.timelineDate < today(getLocalTimeZone()).toString();
    };

    const canRemoveCorrectiveAction = (row: CorrectiveAction): boolean => {
        return !row.status || row.status === 'open';
    };

    const allCorrectiveActionsCompleted = computed(() =>
        form.correctiveActions.length > 0 &&
        form.correctiveActions.every(row => row.timelineDate && (row.status === 'completed' || row.status === 'overdue'))
    );
    const correctiveActionsHasOverdue = computed(() =>
        form.correctiveActions.length > 0 &&
        form.correctiveActions.every(row => row.timelineDate && row.status === 'overdue')
    );

    /* ── Source section ───────────────────────────────────────────────── */

    const showOtherInput = computed(() => form.category === 'others');
    const isExternal = computed(() => form.source === 'external');
    const isInternal = computed(() => form.source === 'internal');


    watch(() => form.category, (val) => {
        if (val !== 'others') form.categoryOther = '';
        form.clearErrors('categoryOther');

        const selected = categoryOptions.find(o => o.value === val);
        if (selected?.source) {
            form.source = selected.source as 'external' | 'internal';
        }
    });

    const currentUserEmployee = computed(() => {
        return (page.props as any).auth?.user?.employee ?? null;
    });

    const currentUser = computed(() => {
        if (!currentUserEmployee.value) return (page.props as any).auth?.user?.name ?? 'Unknown';
        return getFullName(currentUserEmployee.value);
    });

    /* ── Follow-up section ───────────────────────────────────────────── */

    const addFollowUp = () => {
        const employee = currentUserEmployee.value;
        const newIndex = form.followUps.length;
        const willBeEscalated =
            newIndex >= 3 &&
            form.followUps.slice(newIndex - 3, newIndex).every(f => f.carStatus === 'outstanding');

        form.followUps.push({
            followUpDate: today(getLocalTimeZone()).toString(),
            findings: '',
            verifiedBy: {
                id: (page.props as any).auth?.user?.id ?? 0,
                name: currentUser.value,
                initials: employee ? getInitials(employee) : '?',
            },
            carStatus: willBeEscalated ? 'outstanding' : 'closed',
            newDate: undefined,
        });
    };

    const removeFollowUp = (index: number) => {
        form.followUps.splice(index, 1);
    };

    const escalatedFlags = computed(() =>
        form.followUps.map((_, i) => {
            if (i < 3) return false;
            return form.followUps.slice(i - 3, i).every(f => f.carStatus === 'outstanding');
        })
    );
    const isEscalated = (index: number): boolean => escalatedFlags.value[index] ?? false;

    const canAddFollowUp = computed(() => {
        if (form.followUps.length === 0) return true;
        const last = form.followUps[form.followUps.length - 1];
        if (last.carStatus === 'closed') return false;
        if (last.carStatus === 'outstanding') {
            if (!last.newDate) return false;
        }
        return true;
    });

    const isNewDatePassed = (row: FollowUp): boolean => {
        if (!row.newDate) return false;
        return row.newDate < today(getLocalTimeZone()).toString();
    };

    function getMinFollowUpDate(index: number) {
        if (index === 0) return today(getLocalTimeZone());

        const prev = form.followUps[index - 1];
        const prevDate = prev.newDate ?? prev.followUpDate;

        if (prevDate) {
            return parseDate(toDateString(prevDate)).add({ days: 1 });
        }

        return today(getLocalTimeZone());
    }

    const canRemoveFollowUp = (row: FollowUp): boolean => {
        if (row.carStatus === 'closed') return false;
        if (row.carStatus === 'outstanding' && isNewDatePassed(row)) return false;
        return true;
    };

    /* ── Validation ──────────────────────────────────────────────────── */

    const validate = () => {
        form.clearErrors();

        if (!form.dateIssued) form.setError('dateIssued', 'Date issued is required.');
        if (!form.category) form.setError('category', 'Category is required.');
        if (form.category === 'others' && !form.categoryOther.trim())
            form.setError('categoryOther', 'Please specify the category.');
        if (!form.dateOfIncident) form.setError('dateOfIncident', 'Date of incident is required.');

        if (form.source === 'external') {
            if (!form.customerName.trim()) form.setError('customerName', 'Customer / Supplier Name is required.');
            if (!form.contactDetails.trim()) form.setError('contactDetails', 'Contact Details are required.');
        }

        if (form.source === 'internal') {
            if (!form.processFunction.trim()) form.setError('processFunction', 'Process / Function is required.');
            if (!form.isoClauseNo.trim()) form.setError('isoClauseNo', 'ISO Clause No. is required.');
        }

        if (!form.summary.trim()) form.setError('summary', 'Summary is required.');
        if (!form.immediateActions.trim()) form.setError('immediateActions', 'Immediate actions are required.');
        if (!form.rootCause.trim()) form.setError('rootCause', 'Root cause is required.');

        form.correctiveActions.forEach((row, index) => {
            if (!row.correctiveAction.trim())
                form.setError(`correctiveActions.${index}.correctiveAction`, 'Corrective action is required.');
            if (!row.actionOwner.id)
                form.setError(`correctiveActions.${index}.actionOwner`, 'Action owner is required.');
        });

        form.followUps.forEach((row, index) => {
            if (!row.followUpDate)
                form.setError(`followUps.${index}.followUpDate`, 'Follow-up date is required.');
            if (!row.findings.trim())
                form.setError(`followUps.${index}.findings`, 'Findings are required.');
            if (row.carStatus === 'outstanding' && !row.newDate)
                form.setError(`followUps.${index}.newDate`, 'New date is required when status is outstanding.');
        });

        return !Object.keys(form.errors).length;
    };

    return {
        form,
        categoryOptions,
        dateIssued,
        dateOfIncident,
        carRequestStatus,
        isCarLocked,
        cancelCar,
        closeCar,
        showOtherInput,
        isExternal,
        isInternal,
        currentUser,
        currentUserEmployee,
        addCorrectiveAction,
        removeCorrectiveAction,
        originalCorrectiveActionStatus,
        canRemoveCorrectiveAction,
        allCorrectiveActionsCompleted,
        correctiveActionsHasOverdue,
        addFollowUp,
        removeFollowUp,
        isEscalated,
        escalatedFlags,
        canAddFollowUp,
        isNewDatePassed,
        isTimelinePassed,
        canRemoveFollowUp,
        getMinFollowUpDate,
        getInitials,
        validate,
    };
}