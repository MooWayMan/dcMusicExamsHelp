<!-- resources/js/pages/auth/ResetPassword.vue -->
<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import PasswordFields from '@/components/auth/PasswordFields.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import { Spinner } from '@/components/ui/spinner'
import { update } from '@/routes/password'

defineOptions({
    layout: {
        title: 'Reset password',
        description: 'Please enter your new password below',
    },
})

const props = defineProps<{
    token: string
    email: string
}>()

const inputEmail = ref(props.email)
</script>

<template>
    <Head title="Reset password" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <div>
                <MyInputConstructor
                    type="email"
                    name="email"
                    label="Email"
                    size="small"
                    v-model="inputEmail"
                    readonly
                    autocomplete="username"
                    :error="errors.email"
                />
            </div>

            <PasswordFields :errors="errors" label="New password" autofocus />

            <MyButtonConstructor
                type="submit"
                variant="primary"
                size="large"
                fullWidth
                :disabled="processing"
            >
                <Spinner v-if="processing" class="mr-2" />
                Reset password
            </MyButtonConstructor>
        </div>
    </Form>
</template>
