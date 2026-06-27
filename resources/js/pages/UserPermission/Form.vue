<script setup lang="ts">
import { computed, ref } from 'vue';

import { Head, router, usePage } from '@inertiajs/vue3';

import PermissionDropdown from '@/components/DropdownMenuCheckbox.vue';
import FormActions from '@/components/FormActions.vue';
import PermissionFormInput from '@/components/FormInput.vue';
import StatusSelect from '@/components/FormSelect.vue';
import ScrollToTop from '@/components/ScrollToTop.vue';
import { useUserPermissionForm } from '@/composables/useUserPermissionForm';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import userPermissions from '@/routes/user-permissions';
import { type BreadcrumbItem } from '@/types';
import { type UserPermission } from '@/types/permissions';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'User Permissions',
        href: dashboard().url,
    },
];

const page = usePage();
const userPermission = (page.props as { userPermission?: UserPermission | null }).userPermission ?? null;
const mode = computed(() => (userPermission ? 'edit' : 'create'));

const { form, permissionGroups, groupedPermissions, setPermissions, validate } =
    useUserPermissionForm(userPermission);

const submit = () => {
    if (!validate()) return;
    if (mode.value === 'create') form.post(userPermissions.index().url);
    else if (userPermission) form.put(userPermissions.update(userPermission.id).url);
};

const discarding = ref(false);
const goBack = () => {
    if (discarding.value) return;
    discarding.value = true;
    router.visit(userPermissions.index(), { onFinish: () => (discarding.value = false) });
};

const hasChanges = computed(() => form.isDirty);

</script>

<template>

    <Head :title="mode === 'create' ? 'Create Permission' : 'Edit Permission'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit">
            <FormActions :mode="mode" :form="form" :go-back="goBack" :discarding="discarding" :has-changes="hasChanges"
                :name="mode === 'create' ? 'Create Permission' : form.name" />

            <div class="p-6">
                <PermissionFormInput v-model="form.name" class="w-[60%] mb-3" label="Permission Name"
                    placeholder="Enter permission name" :error="form.errors.name" />

                <PermissionDropdown v-for="group in permissionGroups" :key="group.key" :group="group"
                    :permissions="form.permissions" :set-permissions="setPermissions" />

                <StatusSelect v-model="form.status" label="Status" class="mt-10" />

                <div class="mt-4">
                    <strong class="text-sm">Selected Permissions:</strong>
                    <div v-for="(actions, group) in groupedPermissions" :key="group" class="text-sm">
                        <strong>{{ group }}:</strong> {{ actions.join(', ') }}
                    </div>
                    <small v-if="form.errors.permissions" class="block text-red-500">
                        {{ form.errors.permissions }}
                    </small>
                </div>
            </div>
        </form>
    </AppLayout>

    <ScrollToTop />
</template>