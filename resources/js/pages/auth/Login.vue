<!-- resources/js/pages/auth/Login.vue -->
<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import TextLink from '@/components/TextLink.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import { Checkbox } from '@/components/ui/checkbox'
import { Spinner } from '@/components/ui/spinner'
import { store } from '@/routes/login'
import { request } from '@/routes/password'

// Registration was re-enabled 2026-05-02. We can't safely import from
// `@/routes/register` until Wayfinder regenerates its helpers (happens on
// next dev/build), so we link to the literal `/register` URL — Fortify owns
// this path and it's part of its public contract.

defineOptions({
    layout: {
        title: 'Log in to your account',
        description: 'Enter your email and password below to log in',
    },
})

defineProps<{
    status?: string
    canResetPassword: boolean
    canRegister?: boolean
}>()

const email = ref('')
const password = ref('')
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-4 rounded-lg bg-brand-success-soft p-3 text-center text-base font-medium text-brand-success"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div>
                <MyInputConstructor
                    v-model="email"
                    type="email"
                    name="email"
                    label="Email address"
                    placeholder="email@example.com"
                    size="small"
                    required
                    autocomplete="username"
                    :error="errors.email"
                />
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label class="text-lg font-semibold text-brand-text sm:text-xl">Password</label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-base text-brand-accent hover:underline"
                    >
                        Forgot password?
                    </TextLink>
                </div>
                <MyInputConstructor
                    v-model="password"
                    type="password"
                    name="password"
                    ariaLabel="Password"
                    size="small"
                    required
                    autocomplete="current-password"
                    placeholder="Password"
                    :error="errors.password"
                />
            </div>

            <div class="flex items-center gap-3">
                <Checkbox id="remember" name="remember" />
                <label for="remember" class="text-base text-brand-text sm:text-lg">Remember me</label>
            </div>

            <MyButtonConstructor
                type="submit"
                variant="primary"
                size="large"
                fullWidth
                :disabled="processing"
            >
                <Spinner v-if="processing" class="mr-2" />
                Log in
            </MyButtonConstructor>
        </div>

        <div class="flex flex-col items-center gap-2 text-center">
            <p v-if="canRegister" class="text-base text-brand-text-soft sm:text-lg">
                Don&rsquo;t have an account?
                <TextLink href="/register" class="text-brand-accent hover:underline">Sign up</TextLink>
            </p>
            <a href="/" class="text-base text-brand-text-soft hover:text-brand-accent hover:underline sm:text-lg">
                ← Return to home page
            </a>
        </div>
    </Form>
</template>
