<!-- resources/js/pages/admin/Emails/Show.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ArrowLeft } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import EmailNotice from '@/components/groupEmails/EmailNotice.vue'
import EmailPreview from '@/components/groupEmails/EmailPreview.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyProgress from '@/components/reusables/MyProgress.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { useEmailSending } from '@/composables/useEmailSending'
import { usePagination } from '@/composables/usePagination'
import { useWholeListSort } from '@/composables/useWholeListSort'
import type { RecipientRow, SendProgress } from '@/types/groupEmails'

const props = defineProps<{
  email: { id: number; subject: string; stream: string; started: string | null; finished: string | null }
  progress: SendProgress
  html: string
  recipients: RecipientRow[]
  sendsRealEmail: boolean
}>()

const { progress, running, message, run, pause } = useEmailSending(props.email.id, props.progress, () =>
  router.reload({ only: ['email', 'recipients'] }),
)

// Fresh from "Send it now" it starts by itself. Coming back later, he presses Carry on.
onMounted(() => {
  if (progress.value.status === 'sending' && progress.value.waiting === progress.value.total) {
void run()
}
})

const percent = computed(() => (progress.value.total ? Math.round(((progress.value.total - progress.value.waiting) / progress.value.total) * 100) : 0))

const heading = computed(() => ({ draft: 'Draft', sending: 'Part sent', sent: 'Sent', stopped: 'Stopped' })[progress.value.status])

const columns = [
  { key: 'name', title: 'Name' },
  { key: 'email', title: 'Email' },
  { key: 'status', title: 'Result' },
  { key: 'reason', title: 'Why' },
  { key: 'sent_at', title: 'When' },
]

const show = ref('')
const statuses = computed(() => [...new Set(props.recipients.map((r) => r.status))].map((s) => ({ value: s, label: s })))
const shown = computed(() => props.recipients.filter((r) => !show.value || r.status === show.value))
const { sorted, onSort } = useWholeListSort(() => shown.value)
const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(sorted, { scrollToTop: false })

const stopping = ref(false)

function stop() {
  pause()
  router.post(`/admin/emails/${props.email.id}/stop`, {}, { onSuccess: () => router.visit(`/admin/emails/${props.email.id}`) })
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader :title="email.subject" :subtitle="`${email.stream}. Started ${email.started}`" eyebrow="Email" size="compact">
      <template #actions>
        <MyButtonConstructor variant="light" size="small" :icon="ArrowLeft" @click="router.visit('/admin/emails')">All emails</MyButtonConstructor>
      </template>
    </PageHeader>

    <div class="mt-6 flex flex-col gap-6">
      <EmailNotice v-if="message" problem>{{ message }}</EmailNotice>
      <EmailNotice v-if="!sendsRealEmail">This copy of the site doesn't send real emails. Nobody has been emailed.</EmailNotice>

      <MyCardConstructor :title="running ? 'Sending. Keep this page open' : heading">
        <div class="mt-4">
          <MyProgress :percentage="percent" :label="`${progress.sent} of ${progress.total} sent`" />
        </div>
        <div v-if="progress.other" class="mt-3 text-base">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ progress.other }} not sent. The list below says why.</MyTextConstructor>
        </div>
        <div v-if="progress.status === 'sending'" class="mt-4 flex gap-2">
          <MyButtonConstructor v-if="running" size="small" variant="outline" @click="pause">Pause</MyButtonConstructor>
          <MyButtonConstructor v-else size="small" variant="secondary" @click="run">Carry on</MyButtonConstructor>
          <MyButtonConstructor size="small" variant="outline" @click="stopping = true">Stop for good</MyButtonConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor title="Who had it">
        <div class="mt-4 max-w-xs">
          <MySelectConstructor v-model="show" label="Show" size="small" placeholder="Everyone" :options="statuses" />
        </div>
        <MyTableConstructor :data="paged" :columns="columns" rowKey="id" size="medium" bare class="mt-4" @sort="onSort">
          <template #cell-sent_at="{ row }"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.sent_label }}</MyTextConstructor></template>
        </MyTableConstructor>
        <MyPaginationConstructor :page="page" :page-count="pageCount" :showing-from="showingFrom" :showing-to="showingTo" :total="total" noun="person" noun-plural="people" @update:page="goToPage" />
      </MyCardConstructor>

      <EmailPreview :html="html" title="What was sent" />
    </div>

    <MyModalConstructor :open="stopping" title="Stop for good?" width="sm" @close="stopping = false">
      <div class="text-base">
        <MyTextConstructor bodyVariant="inherit" spacing="none">The {{ progress.waiting }} still waiting won't get it. To take a break instead, press Pause.</MyTextConstructor>
      </div>
      <template #footer>
        <MyButtonConstructor size="small" variant="outline" @click="stopping = false">Keep going</MyButtonConstructor>
        <MyButtonConstructor size="small" variant="danger" @click="stop">Stop for good</MyButtonConstructor>
      </template>
    </MyModalConstructor>
  </div>
</template>
