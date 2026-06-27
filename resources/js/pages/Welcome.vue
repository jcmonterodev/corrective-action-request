<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';

import { dashboard } from '@/routes';
import { login } from '@/routes';

const page = usePage();
const companyName = (page.props as any).companyName ?? 'Company';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>

    <Head title="Welcome" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-[#FDFDFC] p-6 dark:bg-[#0a0a0a]">

        <!-- Logo / Icon -->
        <div class="mb-6 flex items-center justify-center w-16 h-16 rounded-2xl bg-green-600 shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24"
                stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
            </svg>
        </div>

        <!-- Title -->
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white mb-2 tracking-tight">
            CAR Automation
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-8 text-center max-w-sm">
            Corrective Action Request management for {{ companyName }}. Sign in to access your dashboard.
        </p>

        <!-- Actions -->
        <div class="flex items-center gap-3">
            <Link v-if="$page.props.auth.user" :href="dashboard().url"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-medium transition">
                Go to Dashboard
            </Link>
            <Link v-else :href="login().url"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-medium transition">
                Sign In
            </Link>
        </div>

        <!-- Footer -->
        <p class="mt-12 text-xs text-gray-400 dark:text-gray-600">
            &copy; {{ new Date().getFullYear() }} {{ companyName }} &mdash; Internal Use Only
        </p>

    </div>
</template>