<!-- resources/js/components/groupEmails/HubSpotImport.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { FileUp } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import type {SelectOption} from '@/components/reusables/MySelectConstructor.vue';
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { postForm } from '@/lib/postForm'
import type { EmailStream, HubSpotResult } from '@/types/groupEmails'

// Bring a HubSpot list over. The file is checked first and nothing is saved
// until he has seen what would happen.
defineProps<{ streams: SelectOption<EmailStream>[]; roles: SelectOption<string>[] }>()

const chooser = ref<HTMLInputElement | null>(null)
const file = ref<File | null>(null)
const stream = ref<EmailStream>('news')
const role = ref('teacher')
const result = ref<HubSpotResult | null>(null)
const saved = ref(false)
const busy = ref(false)
const error = ref('')

function forget() {
  result.value = null
  saved.value = false
  error.value = ''
}

function choose(event: Event) {
  const input = event.target as HTMLInputElement
  file.value = input.files?.[0] ?? null
  input.value = ''
  forget()
}

async function send(save: boolean) {
  if (!file.value) {
return
}

  busy.value = true
  error.value = ''

  const form = new FormData()
  form.append('file', file.value)
  form.append('stream', stream.value)
  form.append('role', role.value)
  form.append('save', save ? '1' : '0')

  const reply = await postForm<HubSpotResult>('/admin/email-lists/hubspot', form)
  busy.value = false

  if (!reply.ok || !reply.body) {
    error.value = reply.message

    return
  }

  result.value = reply.body
  saved.value = save

  if (save) {
router.reload({ only: ['people', 'streams'] })
}
}

const lines = computed(() => {
  const r = result.value

  if (!r) {
return []
}

  return [
    `${r.added} new people added`,
    r.turned_on ? `${r.turned_on} people already here put on this list` : '',
    `${r.already_on} already on this list`,
    `${r.unsubscribed} unsubscribed, and kept off it`,
    `${r.dead} addresses that don't work, blocked`,
    r.left_alone.length ? `${r.left_alone.length} left alone, because they are on the site and haven't said yes to news here: ${r.left_alone.join(', ')}` : '',
    r.invalid.length ? `${r.invalid.length} not a proper email address: ${r.invalid.join(', ')}` : '',
  ].filter(Boolean)
})
</script>

<template>
  <MyCardConstructor title="Bring a list over from HubSpot">
    <div class="mt-3 text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        In HubSpot, open the list and export it as a CSV file with all properties included. Then choose the file here.
      </MyTextConstructor>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
      <MySelectConstructor v-model="stream" label="Which list is it?" size="small" :options="streams" @update:modelValue="forget" />
      <MySelectConstructor v-model="role" label="New people are mostly" size="small" :options="roles" @update:modelValue="forget" />
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-3">
      <MyButtonConstructor size="small" variant="outline" :icon="FileUp" @click="chooser?.click()">Choose the file</MyButtonConstructor>
      <input ref="chooser" type="file" accept=".csv,text/csv" class="hidden" aria-label="HubSpot file" @change="choose" />
      <div v-if="file" class="text-sm"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ file.name }}</MyTextConstructor></div>
      <MyButtonConstructor v-if="file && !result" size="small" :disabled="busy" @click="send(false)">Check it first</MyButtonConstructor>
    </div>

    <div v-if="error" class="mt-4 text-base"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ error }}</MyTextConstructor></div>

    <div v-if="result" class="mt-4 flex flex-col gap-1 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none"><strong>{{ saved ? 'Done' : 'Nothing saved yet. This is what would happen:' }}</strong></MyTextConstructor>
      <MyTextConstructor v-for="line in lines" :key="line" bodyVariant="inherit" spacing="none"><span class="break-words">{{ line }}</span></MyTextConstructor>
      <div v-if="!saved" class="mt-3"><MyButtonConstructor size="small" :disabled="busy" @click="send(true)">Bring them over</MyButtonConstructor></div>
    </div>
  </MyCardConstructor>
</template>
