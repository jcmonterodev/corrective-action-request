<script setup lang="ts">
import { ref } from 'vue';

import { Form, Head, Link, useForm, usePage } from '@inertiajs/vue3';

import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit, testEmail, update } from '@/routes/profile';
import { send } from '@/routes/verification';
import { type BreadcrumbItem } from '@/types';

type Employee = {
    lastname: string;
    firstname: string;
    middlename?: string | null;
    extension?: string | null;
    email?: string | null;
};

type Props = {
    mustVerifyEmail: boolean;
    status?: string;
    testEmailStatus?: 'sent' | 'no_email' | null;
};

defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Profile settings', href: edit().url },
];

const page = usePage();
const user = page.props.auth.user as {
    name: string;
    email: string;
    email_verified_at: string | null;
    employee: Employee;
};
const employee = user.employee;
const companyName = page.props.companyName;

const showModal = ref(false);

const testEmailForm = useForm({});

function sendTestEmail() {
    testEmailForm.post(testEmail().url, {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = true;
        },
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">

        <Head title="Profile settings" />
        <h1 class="sr-only">Profile Settings</h1>

        <!-- Test email sent modal -->
        <Transition enter-active-class="duration-200 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100"
            leave-active-class="duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
                @click.self="showModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-900">

                    <!-- Icon -->
                    <div
                        class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900">
                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>

                    <h2 class="mb-1 text-lg font-semibold text-neutral-900 dark:text-neutral-100">
                        Test email sent!
                    </h2>

                    <p class="mb-4 text-sm text-neutral-600 dark:text-neutral-400">
                        We sent a test email to
                        <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ employee?.email }}</span>.
                        Check your inbox to confirm it arrived.
                    </p>

                    <!-- Spam notice -->
                    <div
                        class="mb-5 flex gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-3 dark:border-amber-800 dark:bg-amber-950">
                        <span class="shrink-0 text-amber-500">📬</span>
                        <p class="text-xs leading-relaxed text-amber-800 dark:text-amber-300">
                            <strong>Don't see it?</strong> It may have landed in your
                            <strong>spam or junk folder</strong>. If so, open it there and
                            mark it as <strong>"Not Spam"</strong> — this ensures you won't
                            miss important CAR notifications in the future.
                        </p>
                    </div>

                    <div class="flex justify-end">
                        <Button variant="custom" @click="showModal = false">Got it</Button>
                    </div>
                </div>
            </div>
        </Transition>

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <Heading variant="small" title="Profile information" description="Update your name and email address" />

                <Form :action="update().url" method="patch" class="space-y-6"
                    v-slot="{ errors, processing, recentlySuccessful }">

                    <div
                        class="rounded-md border border-yellow-200 bg-yellow-50 px-4 py-3 dark:border-yellow-800 dark:bg-yellow-950">
                        <p class="text-sm text-yellow-800 dark:text-yellow-300">
                            ⚠️ Updating these fields will affect your profile across all
                            <strong>{{ companyName }}</strong> automation.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="lastname">Last name</Label>
                            <Input id="lastname" name="lastname" class="block w-full"
                                :default-value="employee?.lastname" required autocomplete="family-name"
                                placeholder="Last name" />
                            <InputError :message="errors.lastname" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="firstname">First name</Label>
                            <Input id="firstname" name="firstname" class="block w-full"
                                :default-value="employee?.firstname" required autocomplete="given-name"
                                placeholder="First name" />
                            <InputError :message="errors.firstname" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="middlename">Middle name <span
                                    class="text-muted-foreground">(optional)</span></Label>
                            <Input id="middlename" name="middlename" class="block w-full"
                                :default-value="employee?.middlename ?? ''" autocomplete="additional-name"
                                placeholder="Middle name" />
                            <InputError :message="errors.middlename" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="extension">Extension <span class="text-muted-foreground">(Jr., Sr.,
                                    III…)</span></Label>
                            <Input id="extension" name="extension" class="block w-full"
                                :default-value="employee?.extension ?? ''" placeholder="e.g. Jr." />
                            <InputError :message="errors.extension" />
                        </div>
                    </div>

                    <!-- Login email -->
                    <div class="grid gap-2">
                        <Label for="email">Login email</Label>
                        <Input id="email" type="email" name="email" class="block w-full" :default-value="user.email"
                            required autocomplete="username" placeholder="Login email address" />
                        <InputError :message="errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="-mt-4 text-sm text-muted-foreground">
                            Your email address is unverified.
                            <Link :href="send()" as="button"
                                class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500">
                                Click here to resend the verification email.
                            </Link>
                        </p>
                        <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            A new verification link has been sent to your email address.
                        </div>
                    </div>

                    <!-- Personal email + test button -->
                    <div class="grid gap-2">
                        <Label for="personal_email">Personal email <span class="text-red-500">*</span></Label>
                        <div class="flex gap-2">
                            <Input id="personal_email" type="email" name="personal_email" class="block w-full"
                                :default-value="employee?.email ?? ''" autocomplete="email"
                                placeholder="Personal email address" required />
                            <Button type="button" variant="outline" size="sm" class="shrink-0"
                                :disabled="testEmailForm.processing || !employee?.email" @click="sendTestEmail">
                                {{ testEmailForm.processing ? 'Sending…' : 'Test email' }}
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            This is separate from your login email and may be used for notifications.
                            Use <strong>Send test</strong> to confirm this address can receive emails.
                        </p>
                        <InputError :message="errors.personal_email" />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="processing" variant="custom" data-test="update-profile-button">Save</Button>
                        <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                            <p v-show="recentlySuccessful" class="text-sm text-neutral-600">Saved.</p>
                        </Transition>
                    </div>
                </Form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>