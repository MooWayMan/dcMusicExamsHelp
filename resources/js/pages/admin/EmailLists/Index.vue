<!-- resources/js/pages/admin/EmailLists/Index.vue -->
<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import EmailNotice from '@/components/groupEmails/EmailNotice.vue'
import HandMadeListPopup from '@/components/groupEmails/HandMadeListPopup.vue'
import HubSpotImport from '@/components/groupEmails/HubSpotImport.vue'
import SaidYesPopup from '@/components/groupEmails/SaidYesPopup.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import type {SelectOption} from '@/components/reusables/MySelectConstructor.vue';
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { usePagination } from '@/composables/usePagination'
import { useWholeListSort } from '@/composables/useWholeListSort'
import type { BookingContact, EmailPerson, HandMadeList, StreamCount } from '@/types/groupEmails'

const props = defineProps<{ people: EmailPerson[]; contacts: BookingContact[]; lists: HandMadeList[]; streams: StreamCount[]; roles: SelectOption<string>[]; ways: SelectOption<string>[] }>()

const { animClass } = usePageAnimation()
const saved = computed(() => (usePage().props.flash as { success?: string } | undefined)?.success)

const popupOpen = ref(false)
const editing = ref<HandMadeList | null>(null)

function open(list: HandMadeList | null) {
  editing.value = list
  popupOpen.value = true
}

// Everyone who can be looked up here: the people on the lists, and those known
// only from exam bookings. Each row says where a "They said yes" is sent.
type Row = Omit<EmailPerson, 'id'> & { id: string; personId: number; saidYesUrl: string }

const everyone = computed<Row[]>(() =>
  [
    ...props.people.map((p) => ({ ...p, id: `person-${p.id}`, personId: p.id, saidYesUrl: `/admin/email-lists/said-yes/${p.id}` })),
    ...props.contacts.map((c) => ({
      name: c.name,
      email: c.email,
      news: false,
      news_how: null,
      news_stopped: null,
      can_say_yes: true,
      updates: false,
      blocked: null,
      id: `contact-${c.id}`,
      personId: c.id,
      saidYesUrl: `/admin/email-lists/said-yes/contact/${c.id}`,
    })),
  ].sort((a, b) => (a.name || a.email).localeCompare(b.name || b.email)),
)

const askingAbout = ref<Row | null>(null)

const search = ref('')
const show = ref('')
const SHOW = [
  { value: 'news', label: 'On News and offers' },
  { value: 'updates', label: 'On Exam updates' },
  { value: 'neither', label: 'On neither' },
  { value: 'blocked', label: "Address doesn't work" },
]

const rows = computed(() => {
  const words = search.value.trim().toLowerCase()

  return everyone.value.filter(
    (p) =>
      (!words || `${p.name} ${p.email}`.toLowerCase().includes(words)) &&
      (!show.value ||
        (show.value === 'news' && p.news) ||
        (show.value === 'updates' && p.updates) ||
        (show.value === 'neither' && !p.news && !p.updates) ||
        (show.value === 'blocked' && p.blocked)),
  )
})

const { sorted, onSort } = useWholeListSort(() => rows.value)
const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(sorted, { scrollToTop: false })

const columns = [
  { key: 'name', title: 'Name' },
  { key: 'email', title: 'Email' },
  { key: 'news', title: 'News' },
  { key: 'updates', title: 'Updates' },
  { key: 'blocked', title: "Doesn't work", sortable: false },
]

const blocking = useForm({ emails: '' })

function block() {
  blocking.post('/admin/email-lists/block', { preserveScroll: true, onSuccess: () => blocking.reset() })
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Email Lists" subtitle="Who can be emailed, and the lists you make yourself" eyebrow="Admin" size="compact">
      <template #actions>
        <MyButtonConstructor variant="light" size="small" :icon="Plus" @click="open(null)">New list</MyButtonConstructor>
      </template>
    </PageHeader>

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <EmailNotice v-if="saved">{{ saved }}</EmailNotice>

      <div class="grid gap-6 sm:grid-cols-2">
        <MyCardConstructor v-for="s in streams" :key="s.value" :title="s.label">
          <div class="mt-3 text-3xl font-bold"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-accent-dark" spacing="none">{{ s.count }}</MyTextConstructor></div>
          <div class="mt-1 text-sm">
            <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
              {{ s.value === 'news' ? 'People who said yes to news' : 'People with an account or in the commission scheme' }}
            </MyTextConstructor>
          </div>
        </MyCardConstructor>
      </div>

      <MyCardConstructor title="Your own lists">
        <div v-if="!lists.length" class="mt-3 text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">None yet. Make one to pick out particular people, or to leave some out.</MyTextConstructor>
        </div>
        <div v-for="list in lists" :key="list.id" class="flex items-center justify-between gap-3 border-b border-brand-border py-3 last:border-b-0">
          <div class="text-base"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ list.name }} ({{ list.members.length }})</MyTextConstructor></div>
          <MyButtonConstructor size="small" variant="outline" :aria-label="`Open ${list.name}`" @click="open(list)">Open</MyButtonConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor title="Everyone">
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <MyInputConstructor v-model="search" type="search" label="Find someone" size="compact" placeholder="Name or email" />
          <MySelectConstructor v-model="show" label="Show" size="small" placeholder="Everyone" :options="SHOW" />
        </div>
        <MyTableConstructor :data="paged" :columns="columns" rowKey="id" size="medium" bare class="mt-4" @sort="onSort">
          <template #cell-news="{ row }">
            <div class="flex flex-wrap items-center gap-2">
              <MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.news ? 'Yes' : 'No' }}</MyTextConstructor>
              <div v-if="row.news_how || row.news_stopped" class="text-sm">
                <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ row.news_how ?? `They said no, ${row.news_stopped}` }}</MyTextConstructor>
              </div>
              <MyButtonConstructor v-if="row.can_say_yes" size="small" variant="outline" :aria-label="`${row.name || row.email} said yes`" @click="askingAbout = row as Row">They said yes</MyButtonConstructor>
            </div>
          </template>
          <template #cell-updates="{ row }"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.updates ? 'Yes' : 'No' }}</MyTextConstructor></template>
          <template #cell-blocked="{ row }">
            <div v-if="row.blocked" class="flex flex-wrap items-center gap-2">
              <MyTextConstructor bodyVariant="inherit" spacing="none">Since {{ row.blocked }}</MyTextConstructor>
              <MyButtonConstructor size="small" variant="outline" :aria-label="`Allow ${row.email} again`" @click="router.post(`/admin/email-lists/unblock/${row.personId}`, {}, { preserveScroll: true })">Allow again</MyButtonConstructor>
            </div>
          </template>
        </MyTableConstructor>
        <MyPaginationConstructor :page="page" :page-count="pageCount" :showing-from="showingFrom" :showing-to="showingTo" :total="total" noun="person" noun-plural="people" @update:page="goToPage" />
      </MyCardConstructor>

      <MyCardConstructor title="Addresses that don't work">
        <div class="mt-3 text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            When Gmail says an email couldn't be delivered, paste the address here and it won't be emailed again.
          </MyTextConstructor>
        </div>
        <div class="mt-4"><MyTextareaConstructor v-model="blocking.emails" label="Addresses" size="compact" :rows="3" :error="blocking.errors.emails" /></div>
        <div class="mt-3"><MyButtonConstructor size="small" :disabled="blocking.processing || !blocking.emails" @click="block">Block them</MyButtonConstructor></div>
      </MyCardConstructor>

      <HubSpotImport :streams="streams" :roles="roles" />
    </div>

    <SaidYesPopup v-if="askingAbout" :person="askingAbout" :url="askingAbout.saidYesUrl" :ways="ways" @close="askingAbout = null" />
    <HandMadeListPopup v-if="popupOpen" :list="editing" :people="people" @close="popupOpen = false" />
  </div>
</template>
