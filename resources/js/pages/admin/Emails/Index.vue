<!-- resources/js/pages/admin/Emails/Index.vue -->
<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import EmailNotice from '@/components/groupEmails/EmailNotice.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { EMAIL_STARTERS  } from '@/data/emailSections'
import type {EmailStarter} from '@/data/emailSections';
import type { EmailRow } from '@/types/groupEmails'

const props = defineProps<{
  emails: EmailRow[]
  templates: { id: number; template_name: string }[]
  sentToday: number
  dailyLimit: number
  sendsRealEmail: boolean
}>()

const { animClass } = usePageAnimation()
const saved = computed(() => (usePage().props.flash as { success?: string } | undefined)?.success)

const columns = [
  { key: 'subject', title: 'Email', width: '45%' },
  { key: 'stream', title: 'Kind' },
  { key: 'progress', title: 'Sent' },
  { key: 'changed_at', title: 'Date' },
  { key: 'action', title: '', sortable: false },
]

const STATUS = { draft: 'Draft', sending: 'Part sent', sent: 'Sent', stopped: 'Stopped' }

const rows = computed(() =>
  props.emails.map((e) => ({
    ...e,
    subject: e.subject || 'No subject yet',
    progress: e.status === 'draft' ? STATUS.draft : `${STATUS[e.status]}: ${e.sent_count} of ${e.recipients_count}`,
  })),
)

const choosing = ref(false)
const deleting = ref<{ id: number; name: string } | null>(null)
const busy = ref(false)
const whenDone = { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) }

function begin(starter: EmailStarter) {
  router.post('/admin/emails', starter.content({ today: new Date(), commission: usePage().props.commissionScheme }) as never, whenDone)
}

function copyOf(id: number) {
  router.post('/admin/emails', { copy_id: id }, whenDone)
}

function remove() {
  if (deleting.value) {
router.delete(`/admin/emails/${deleting.value.id}`, { ...whenDone, onSuccess: () => (deleting.value = null) })
}
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Emails" subtitle="Write one email and send it to a whole list, from your own Gmail" eyebrow="Admin" size="compact">
      <template #actions>
        <MyButtonConstructor variant="light" size="small" :icon="Plus" @click="choosing = true">New email</MyButtonConstructor>
      </template>
    </PageHeader>

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <EmailNotice v-if="saved">{{ saved }}</EmailNotice>
      <EmailNotice v-if="!sendsRealEmail">This copy of the site doesn't send real emails, so you can try everything here safely.</EmailNotice>

      <MyCardConstructor title="Your emails">
        <MyTableConstructor v-if="rows.length" :data="rows" :columns="columns" rowKey="id" size="medium" bare class="mt-4">
          <template #cell-changed_at="{ row }"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.changed }}</MyTextConstructor></template>
          <template #cell-action="{ row }">
            <div class="flex flex-wrap gap-2">
              <MyButtonConstructor size="small" variant="outline" @click="router.visit(`/admin/emails/${row.id}`)">Open</MyButtonConstructor>
              <MyButtonConstructor size="small" variant="outline" :disabled="busy" @click="copyOf(row.id)">Copy</MyButtonConstructor>
              <MyButtonConstructor v-if="row.status === 'draft'" size="small" variant="outline" @click="deleting = { id: row.id, name: row.subject }">Delete</MyButtonConstructor>
            </div>
          </template>
        </MyTableConstructor>
        <div v-else class="mt-3 text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Nothing yet. Press New email to start one.</MyTextConstructor>
        </div>
        <div class="mt-4 text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            {{ sentToday }} of {{ dailyLimit }} group emails sent in the last 24 hours.
          </MyTextConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor v-if="templates.length" title="Your templates">
        <div v-for="t in templates" :key="t.id" class="flex flex-wrap items-center justify-between gap-3 border-b border-brand-border py-3 last:border-b-0">
          <div class="text-base"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ t.template_name }}</MyTextConstructor></div>
          <div class="flex gap-2">
            <MyButtonConstructor size="small" variant="outline" :disabled="busy" @click="copyOf(t.id)">Use it</MyButtonConstructor>
            <MyButtonConstructor size="small" variant="outline" @click="router.visit(`/admin/emails/${t.id}/edit`)">Change it</MyButtonConstructor>
            <MyButtonConstructor size="small" variant="outline" @click="deleting = { id: t.id, name: t.template_name }">Delete</MyButtonConstructor>
          </div>
        </div>
      </MyCardConstructor>
    </div>

    <MyModalConstructor :open="choosing" title="Start from" @close="choosing = false">
      <div v-for="s in EMAIL_STARTERS" :key="s.value" class="flex items-center justify-between gap-4 border-b border-brand-border py-3 last:border-b-0">
        <div>
          <MyTextConstructor variant="button" spacing="none"><template #myTitle>{{ s.label }}</template></MyTextConstructor>
          <div class="mt-1 text-sm"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ s.hint }}</MyTextConstructor></div>
        </div>
        <div class="shrink-0"><MyButtonConstructor size="small" :disabled="busy" :aria-label="`Start from ${s.label}`" @click="begin(s)">Use it</MyButtonConstructor></div>
      </div>
    </MyModalConstructor>

    <MyModalConstructor :open="deleting !== null" :title="`Delete “${deleting?.name}”?`" width="sm" @close="deleting = null">
      <div class="text-base"><MyTextConstructor bodyVariant="inherit" spacing="none">It can't be brought back.</MyTextConstructor></div>
      <template #footer>
        <MyButtonConstructor size="small" variant="outline" @click="deleting = null">Keep it</MyButtonConstructor>
        <MyButtonConstructor size="small" variant="danger" :disabled="busy" @click="remove">Delete</MyButtonConstructor>
      </template>
    </MyModalConstructor>
  </div>
</template>
