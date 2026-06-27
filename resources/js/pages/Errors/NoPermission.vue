<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import { dashboard } from '@/routes';

defineProps<{
  message?: string;
}>();
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center p-6 bg-[#FDFDFC] dark:bg-[#0a0a0a]">

    <!-- Icon -->
    <div class="mb-6 flex items-center justify-center w-16 h-16 rounded-2xl bg-red-100 dark:bg-red-950/40">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-red-600 dark:text-red-400" fill="none"
        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round"
          d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
      </svg>
    </div>

    <!-- Text -->
    <h1 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Access Denied</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-sm mb-8">
      {{ message ?? 'You do not have permission to view this page.' }}
    </p>

    <!-- Action -->
    <Link :href="dashboard().url"
      class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition">
      Go to Dashboard
    </Link>

  </div>
</template>