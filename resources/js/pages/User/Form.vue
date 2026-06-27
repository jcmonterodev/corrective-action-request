<script setup lang="ts">
import { computed, ref } from 'vue';

import { Head, router, useForm } from '@inertiajs/vue3';

import FormActions from '@/components/FormActions.vue';
import FormSelect from '@/components/FormSelect.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import { getFullName } from '@/composables/useInitials';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import users from '@/routes/users';
import { type BreadcrumbItem } from '@/types';
import { type PermissionOption, type UserDetail } from '@/types/users';

const props = defineProps<{
    user: UserDetail;
    permissions: PermissionOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Users', href: users.index().url },
    { title: 'Edit User', href: dashboard().url },
];


// ── helpers ────────────────────────────────────────────────────────────────

const fullName = computed(() => getFullName({
    ...props.user,
    middlename: props.user.middlename ?? undefined,
    extension: props.user.extension ?? undefined,
}));

// ── form ───────────────────────────────────────────────────────────────────

const form = useForm({
    user_permission_id: props.user.user_permission_id
        ? Number(props.user.user_permission_id)
        : null as number | null,
});

const submit = () => {
    form.put(users.update(props.user.id).url);
};

const discarding = ref(false);
const goBack = () => {
    if (discarding.value) return;
    discarding.value = true;
    router.visit(users.index(), { onFinish: () => (discarding.value = false) });
};

const hasChanges = computed(() => form.isDirty);
</script>

<template>

    <Head title="Edit User" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit">
            <FormActions mode="edit" :form="form" :go-back="goBack" :discarding="discarding" :has-changes="hasChanges"
                :name="fullName" />

            <div class="p-6 space-y-6 max-w-2xl">

                <!-- Read-only user info -->
                <div class="grid grid-cols-1 gap-4 rounded-lg border border-border bg-muted/40 p-4">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">
                            Full Name
                        </p>
                        <p class="text-sm font-semibold">{{ fullName }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground uppercase tracking-wide mb-1">
                            Email
                        </p>
                        <p class="text-sm">{{ user.email }}</p>
                    </div>
                </div>

                <!-- Permission assignment -->
                <div>
                    <label class="block text-sm font-medium mb-1.5">
                        Permission Group
                    </label>
                    <FormSelect v-model="form.user_permission_id" trigger-class="w-full" :no-margin="true"
                        :options="permissions.map(p => ({ label: p.name, value: p.id }))"
                        :error="form.errors.user_permission_id" placeholder="— No permission assigned —" />
                </div>

            </div>
        </form>
    </AppLayout>

    <ScrollToTop />
</template>