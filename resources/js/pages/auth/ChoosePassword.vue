<!-- resources/js/pages/auth/ChoosePassword.vue -->
<!-- For someone who has just joined the commission scheme and pressed the button in their welcome email. We already have everything else. -->
<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3'
import PasswordFields from '@/components/auth/PasswordFields.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

defineOptions({
  layout: {
    title: 'Choose a password',
    description: 'Then your dashboard opens',
  },
})

defineProps<{ firstName: string; email: string }>()
</script>

<template>
  <Head title="Choose a password" />

  <Form action="/teacher-commission/password" method="post" v-slot="{ errors, processing }" class="flex flex-col gap-6">
    <div class="text-lg">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        Hi {{ firstName }}, you'll log in with <strong class="break-words">{{ email }}</strong> and this password.
      </MyTextConstructor>
    </div>

    <!-- Out of sight, so a password manager saves the password under the right account. -->
    <input type="email" :value="email" autocomplete="username" readonly class="sr-only" tabindex="-1" aria-hidden="true" />

    <PasswordFields :errors="errors" autofocus />

    <div v-if="errors.email" role="alert" class="text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="!text-brand-danger" spacing="none">
        {{ errors.email }} Please email me at musicexams@musicexams.help and I'll sort it out.
      </MyTextConstructor>
    </div>

    <MyButtonConstructor type="submit" size="large" fullWidth :disabled="processing">Open my dashboard</MyButtonConstructor>
  </Form>
</template>
