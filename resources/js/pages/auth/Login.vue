<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/login';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <AuthBase title="Corrective Action Request" description="Log in with your company credentials to continue">

        <Head title="Log In" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <Form :action="store()" :reset-on-success="['password']" v-slot="{ errors, processing }"
            class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input id="email" type="email" name="email" required autofocus :tabindex="1" autocomplete="email"
                        placeholder="you@company.com" />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <Input id="password" type="password" name="password" required :tabindex="2"
                        autocomplete="current-password" placeholder="Password" />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Keep me logged in</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-2 w-full" :tabindex="4" variant="custom" :disabled="processing"
                    data-test="login-button">
                    <Spinner v-if="processing" />
                    Log In
                </Button>
            </div>

            <p class="text-center text-xs text-muted-foreground">
                Access is restricted to authorized personnel only.<br />
                Contact your system administrator if you need access.
            </p>
        </Form>
    </AuthBase>
</template>