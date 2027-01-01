<!-- resources/js/pages/auth/Register.vue -->
<script setup lang="ts">
import { ref } from 'vue'
import { Form, Head } from '@inertiajs/vue3'
import NewsQuestion from '@/components/NewsQuestion.vue'
import PasswordFields from '@/components/auth/PasswordFields.vue'
import TextLink from '@/components/TextLink.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyRadioConstructor, { type RadioOption } from '@/components/reusables/MyRadioConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { Spinner } from '@/components/ui/spinner'
import { store as login } from '@/routes/login'

// Wayfinder may not yet expose `@/routes/register` on first dev/build after
// turning registration back on (it's regenerated when Vite runs against the
// freshly-routed app), so we POST to the literal `/register` URL — Fortify
// owns this route and the path is part of its public contract.

defineOptions({
    layout: {
        title: 'Create your account',
        description: 'Sign up to see your candidates and download their results',
    },
})

const props = defineProps<{
    roles: string[]
    /** Set for someone who has just joined the commission scheme. */
    prefill?: { name: string; email: string; role: string } | null
}>()

const name = ref(props.prefill?.name ?? '')
const email = ref(props.prefill?.email ?? '')
const role = ref(props.prefill?.role ?? '')
const news = ref('')

const roleOptions: RadioOption[] = [
    {
        value: 'teacher',
        label: 'Teacher',
        description: "I'm a music teacher entering candidates through centre 120 — or planning to.",
    },
    {
        value: 'parent',
        label: 'Parent / Guardian',
        description: "I'm the parent or guardian of an under-18 candidate.",
    },
    {
        value: 'self',
        label: 'Adult candidate (18+)',
        description: "I'm taking the exam myself and I'm 18 or over.",
    },
    {
        value: 'school_admin',
        label: 'School Admin',
        description: "I'm school office staff arranging exams for our pupils.",
    },
]

// Filter to only show roles the backend will accept (admin is excluded
// server-side; this is belt-and-braces for the UI).
const visibleRoles = roleOptions.filter((opt) => props.roles.includes(opt.value) && opt.value !== 'admin')
</script>

<template>
    <Head title="Create your account" />

    <Form
        action="/register"
        method="post"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <MyInputConstructor
                v-model="name"
                type="text"
                name="name"
                label="Your name"
                placeholder="Jane Smith"
                size="small"
                required
                autofocus
                autocomplete="name"
                :error="errors.name"
            />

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

            <MyRadioConstructor v-model="role" name="role" label="I’m signing up as" :options="visibleRoles" :error="errors.role" required />

            <PasswordFields :errors="errors" />

            <div>
                <NewsQuestion v-model="news" :error="errors.marketing_consent" />
                <div class="mt-3 text-sm">
                    <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="tight">
                        You&rsquo;ll get emails about your exams either way: results, reminders and account notices.
                        See our <a href="/privacy" class="text-brand-accent hover:underline">privacy policy</a>.
                    </MyTextConstructor>
                </div>
            </div>

            <MyButtonConstructor
                type="submit"
                variant="primary"
                size="large"
                fullWidth
                :disabled="processing"
            >
                <Spinner v-if="processing" class="mr-2" />
                Create account
            </MyButtonConstructor>
        </div>

        <div class="flex flex-col items-center gap-2 text-center">
            <p class="text-base text-brand-text-soft sm:text-lg">
                Already have an account?
                <TextLink :href="login().url" class="text-brand-accent hover:underline">Log in</TextLink>
            </p>
            <a href="/" class="text-base text-brand-text-soft hover:text-brand-accent hover:underline sm:text-lg">
                ← Return to home page
            </a>
        </div>
    </Form>
</template>
