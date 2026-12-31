<!-- resources/js/pages/admin/Emails/Edit.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Bookmark, FlaskConical, Send } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import EmailBlocks from '@/components/groupEmails/EmailBlocks.vue'
import EmailLook from '@/components/groupEmails/EmailLook.vue'
import EmailNotice from '@/components/groupEmails/EmailNotice.vue'
import EmailPreview from '@/components/groupEmails/EmailPreview.vue'
import EmailWho from '@/components/groupEmails/EmailWho.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { useEmailDraft } from '@/composables/useEmailDraft'
import { sendJson } from '@/lib/sendJson'
import type { EmailChoices, EmailDraft, EmailState } from '@/types/groupEmails'

const props = defineProps<{ email: EmailDraft; state: EmailState; choices: EmailChoices; testTo: string; sendsRealEmail: boolean }>()

const { draft, state, saving, error, saveNow } = useEmailDraft(props.email, props.state)

const popup = ref<'test' | 'template' | 'send' | null>(null)
const busy = ref(false)
const message = ref('')
const problem = ref('')
const testAddress = ref(props.testTo)
const templateName = ref(props.email.template_name ?? '')

const streamLabel = computed(() => props.choices.streams.find((s) => s.value === draft.stream)?.label ?? '')

async function open(which: 'test' | 'template' | 'send') {
  message.value = ''
  problem.value = ''

  if (await saveNow()) {
popup.value = which
}
}

async function sendTest() {
  busy.value = true
  const response = await sendJson(`/admin/emails/${props.email.id}/test`, 'POST', { to: testAddress.value }).catch(() => null)
  const body = await response?.json().catch(() => null)
  busy.value = false

  if (response?.ok) {
    message.value = body.message
    popup.value = null
  } else {
    problem.value = body?.message ?? 'The test could not be sent.'
  }
}

function go(path: string, data: Record<string, string>) {
  router.post(`/admin/emails/${props.email.id}/${path}`, data, {
    preserveScroll: true,
    preserveState: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
    onError: (errors) => (problem.value = Object.values(errors).join(' ')),
    onSuccess: () => {
      popup.value = null

      if (path === 'template') {
message.value = `Saved as the template “${data.name}”.`
}
    },
  })
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader
      :title="email.template_name ? `Template: ${email.template_name}` : 'Write an email'"
      :subtitle="saving ? 'Saving…' : 'Saves by itself as you go'"
      eyebrow="Admin"
      size="compact"
    >
      <template #actions>
        <div class="flex flex-wrap gap-2">
          <MyButtonConstructor variant="light" size="small" :icon="ArrowLeft" @click="router.visit('/admin/emails')">All emails</MyButtonConstructor>
          <MyButtonConstructor variant="light" size="small" :icon="FlaskConical" @click="open('test')">Send a test</MyButtonConstructor>
          <template v-if="!email.template_name">
            <MyButtonConstructor variant="light" size="small" :icon="Bookmark" @click="open('template')">Save as template</MyButtonConstructor>
            <MyButtonConstructor variant="secondary" size="small" :icon="Send" @click="open('send')">Send it</MyButtonConstructor>
          </template>
        </div>
      </template>
    </PageHeader>

    <div class="mt-6 flex flex-col gap-4">
      <EmailNotice v-if="error" problem>{{ error }}</EmailNotice>
      <EmailNotice v-if="message">{{ message }}</EmailNotice>
    </div>

    <div class="mt-4 grid items-start gap-6 xl:grid-cols-2">
      <div class="flex min-w-0 flex-col gap-6">
        <EmailWho :modelValue="draft" :choices="choices" :count="state.count" />

        <MyCardConstructor title="Subject">
          <div class="mt-4 flex flex-col gap-4">
            <MyInputConstructor v-model="draft.subject" label="Subject" size="compact" />
            <MyInputConstructor v-model="draft.preview_text" label="Line shown beside it in the inbox" size="compact" />
          </div>
        </MyCardConstructor>

        <EmailLook v-model="draft.design" />
        <EmailBlocks v-model="draft.blocks" :stream="draft.stream" />
      </div>

      <div class="min-w-0 xl:sticky xl:top-28">
        <EmailPreview :html="state.html" />
      </div>
    </div>

    <MyModalConstructor :open="popup === 'test'" title="Send a test" subtitle="Only this address gets it" @close="popup = null">
      <MyInputConstructor v-model="testAddress" type="email" label="Send it to" size="compact" :error="problem" />
      <template #footer>
        <MyButtonConstructor size="small" variant="outline" @click="popup = null">Cancel</MyButtonConstructor>
        <MyButtonConstructor size="small" :disabled="busy" @click="sendTest">Send test</MyButtonConstructor>
      </template>
    </MyModalConstructor>

    <MyModalConstructor :open="popup === 'template'" title="Save as a template" subtitle="Using a name you already have replaces that one" @close="popup = null">
      <MyInputConstructor v-model="templateName" label="Name" size="compact" :error="problem" />
      <template #footer>
        <MyButtonConstructor size="small" variant="outline" @click="popup = null">Cancel</MyButtonConstructor>
        <MyButtonConstructor size="small" :disabled="busy || !templateName" @click="go('template', { name: templateName })">Save</MyButtonConstructor>
      </template>
    </MyModalConstructor>

    <MyModalConstructor :open="popup === 'send'" :title="state.problems.length ? 'Not ready yet' : `Send to ${state.count} ${state.count === 1 ? 'person' : 'people'}?`" @close="popup = null">
      <div class="flex flex-col gap-3 text-base">
        <template v-if="state.problems.length">
          <MyTextConstructor v-for="p in state.problems" :key="p" bodyVariant="inherit" spacing="none">{{ p }}</MyTextConstructor>
        </template>
        <template v-else>
          <MyTextConstructor bodyVariant="inherit" spacing="none"><strong>{{ draft.subject }}</strong></MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" spacing="none">Kind of email: {{ streamLabel }}</MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" spacing="none">
            It can't be called back or changed once it starts. Keep the next page open while it sends. If you close it, it waits for you to come back.
          </MyTextConstructor>
          <MyTextConstructor v-if="!sendsRealEmail" bodyVariant="inherit" spacing="none">This copy of the site doesn't send real emails, so nobody will get it.</MyTextConstructor>
        </template>
        <MyTextConstructor v-if="problem" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ problem }}</MyTextConstructor>
      </div>
      <template #footer>
        <MyButtonConstructor size="small" variant="outline" @click="popup = null">Not yet</MyButtonConstructor>
        <MyButtonConstructor v-if="!state.problems.length" size="small" variant="secondary" :disabled="busy || state.count === 0" @click="go('start', {})">Send it now</MyButtonConstructor>
      </template>
    </MyModalConstructor>
  </div>
</template>
