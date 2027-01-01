<!-- resources/js/pages/admin/EmailLists/Index.vue -->
<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import AddPersonPopup from '@/components/groupEmails/AddPersonPopup.vue'
import EmailNotice from '@/components/groupEmails/EmailNotice.vue'
import HandMadeListPopup from '@/components/groupEmails/HandMadeListPopup.vue'
import HubSpotImport from '@/components/groupEmails/HubSpotImport.vue'
import PeopleTable from '@/components/groupEmails/PeopleTable.vue'
import SaidNoPopup from '@/components/groupEmails/SaidNoPopup.vue'
import SaidYesPopup from '@/components/groupEmails/SaidYesPopup.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import type {SelectOption} from '@/components/reusables/MySelectConstructor.vue';
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import type { BookingContact, EmailPerson, HandMadeList, ListedPerson, StreamCount } from '@/types/groupEmails'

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
// only from exam bookings.
const everyone = computed<ListedPerson[]>(() =>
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

const askingAbout = ref<ListedPerson | null>(null)
const takingOff = ref<ListedPerson | null>(null)
const adding = ref(false)

const search = ref('')

const found = computed(() => {
  const words = search.value.trim().toLowerCase()

  return everyone.value.filter((p) => !words || `${p.name} ${p.email}`.toLowerCase().includes(words))
})

// Everyone is in exactly one of the three. "Said no" is only for someone who
// chose no or unsubscribed: no answer is not a no.
const saidYes = computed(() => found.value.filter((p) => p.news))
const noAnswer = computed(() => found.value.filter((p) => !p.news && p.can_say_yes))
const leaveAlone = computed(() => found.value.filter((p) => !p.news && !p.can_say_yes))

const blocking = useForm({ emails: '' })

function block() {
  blocking.post('/admin/email-lists/block', { preserveScroll: true, onSuccess: () => blocking.reset() })
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Email Lists" subtitle="Who can be emailed, and the lists you make yourself" eyebrow="Admin" size="compact">
      <template #actions>
        <MyButtonConstructor variant="light" size="small" :icon="Plus" @click="adding = true">Add someone</MyButtonConstructor>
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
        <div class="mt-4"><MyButtonConstructor size="small" variant="outline" :icon="Plus" @click="open(null)">New list</MyButtonConstructor></div>
      </MyCardConstructor>

      <MyInputConstructor v-model="search" type="search" label="Find someone" size="compact" placeholder="Name or email" />

      <PeopleTable kind="yes" title="OK to email" about="They said yes, so they get News and offers." :people="saidYes" @said-no="takingOff = $event" />
      <PeopleTable kind="no-answer" title="No answer yet" about="They don't get News and offers. If one of them tells you they'd like to, press the button." :people="noAnswer" @said-yes="askingAbout = $event" />
      <PeopleTable kind="no" title="Said no, or doesn't work" about="They won't get News and offers. Leave these alone." :people="leaveAlone" />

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
    <SaidNoPopup v-if="takingOff" :person="takingOff" @close="takingOff = null" />
    <AddPersonPopup v-if="adding" :ways="ways" :roles="roles" @close="adding = false" />
    <HandMadeListPopup v-if="popupOpen" :list="editing" :people="people" @close="popupOpen = false" />
  </div>
</template>
