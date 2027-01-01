<!-- resources/js/pages/auth/VerifyEmail.vue -->
<!-- Where a new account waits until its email is confirmed. A dashboard shows pupils' names and results, so the address has to be proved first. -->
<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3'
import TextLink from '@/components/TextLink.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { logout } from '@/routes'
import { edit } from '@/routes/profile'
import { send } from '@/routes/verification'

defineOptions({
  layout: {
    title: 'Check your email',
    description: 'One more step before your dashboard opens',
  },
})

defineProps<{ status?: string; email: string }>()

// They're signed in while they wait, so this signs them out first. "Log out"
// puzzled people who didn't feel signed in yet.
function startAgain() {
  router.flushAll()
  router.visit('/register')
}
</script>

<template>
  <Head title="Check your email" />

  <div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 text-lg">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        I've sent an email to <strong class="break-words">{{ email }}</strong>. Press the button in it and your dashboard opens.
      </MyTextConstructor>
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        Your dashboard can show pupils' names and results, so I check that the address is yours first. If the email isn't there in a few minutes, look in your spam folder.
      </MyTextConstructor>
    </div>

    <div v-if="status === 'verification-link-sent'" role="status" class="rounded-lg bg-brand-success-soft p-3 text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-success" alignment="center" spacing="none">Sent again.</MyTextConstructor>
    </div>

    <Form v-bind="send.form()" v-slot="{ processing }">
      <MyButtonConstructor type="submit" variant="outline" size="large" fullWidth :disabled="processing">Send it again</MyButtonConstructor>
    </Form>

    <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-base">
      <TextLink :href="edit()" class="text-brand-accent hover:underline">Wrong address? Change it</TextLink>
      <TextLink :href="logout()" as="button" class="text-brand-accent hover:underline" @success="startAgain">Not you? Start again</TextLink>
    </div>
  </div>
</template>
