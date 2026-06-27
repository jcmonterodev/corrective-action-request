<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

import DataTable from '@/components/DataTable.vue';
import { useCan } from '@/composables/useCan';
import { getFullName } from '@/composables/useInitials';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import users from '@/routes/users';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Users', href: dashboard().url },
];

const can = useCan();
const targetRoute = users.index().url;

interface UserRow {
    id: number;
    email: string;
    firstname: string;
    middlename: string | null;
    lastname: string;
    extension: string | null;
    permission_name: string | null;
    user_permission_id: number | null;
}

interface PaginatedData {
    data: UserRow[];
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

const editUser = (user: UserRow) => {
    router.get(users.edit(user.id).url);
};
</script>

<template>

    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-4 p-4">
            <DataTable :targetRoute="targetRoute" :tableData="tableData" :filters="filters" :columns="[
                {
                    key: 'lastname',
                    label: 'Full Name',
                    sortable: true,
                    formatter: (_val, item) => getFullName(item),
                },
                { key: 'email', label: 'Email', sortable: true },
                { key: 'permission_name', label: 'Permission', sortable: true, default: '—' },
            ]" :actions="[
                {
                    label: 'Edit',
                    handler: editUser,
                    variant: 'outline',
                    class: 'dark:border-gray-600',
                    isShow: can('updateUser'),
                },
            ]" :entriesOptions="entries" :errors="errors" />
        </div>
    </AppLayout>
</template>