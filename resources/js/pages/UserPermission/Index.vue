<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

import DataTable from '@/components/DataTable.vue';
import FlashToast from '@/components/FlashToast.vue';
import { useCan } from '@/composables/useCan';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import userPermissions from '@/routes/user-permissions';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'User Permissions',
        href: dashboard().url,
    },
];
const can = useCan();
const targetRoute = userPermissions.index().url;
interface PaginatedData {
    data: any[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

defineProps<{
    tableData: PaginatedData;
    filters: {
        search: string;
        per_page: number;
        sort_key: string;
        sort_order: string;
    };
    errors?: Record<string, string[]>;
}>();

const entries = [5, 10, 25, 50];

const addUser = () => {
    router.get(userPermissions.create().url);
};

const editUser = (userPermission: { id: number }) => {
    router.get(userPermissions.edit(userPermission.id).url);
};

const deleteUser = (userPermission: any) => {
    if (confirm('Are you sure?')) {
        router.delete(userPermissions.destroy(userPermission.id).url, {
            preserveScroll: true,
        });
    }
};
</script>

<template>

    <Head title="User Permissions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <FlashToast />

        <div class="space-y-4 p-4">
            <div class="mb-2 mb-5 flex items-center justify-between">
                <Button v-if="can('createUserPermission')" @click="addUser" variant="custom" class="min-w-30">
                    <CirclePlus :stroke-width="2.25" /> Create Permission
                </Button>
            </div>

            <DataTable :targetRoute="targetRoute" :tableData="tableData" :filters="filters" :columns="[
                { key: 'name', label: 'Name', sortable: true },
                {
                    key: 'status',
                    label: 'Status',
                    sortable: false,
                    isStatus: true,
                },
            ]" :actions="[
                {
                    label: 'Edit',
                    handler: editUser,
                    variant: 'outline',
                    class: 'dark:border-gray-600',
                    isShow: can('updateUserPermission'),
                },
                {
                    label: 'Delete',
                    handler: deleteUser,
                    variant: 'destructive',
                    class: 'dark:border-red-600',
                    isShow: can('deleteUserPermission'),
                },
            ]" :entriesOptions="entries" :errors="errors" />
        </div>
    </AppLayout>
</template>