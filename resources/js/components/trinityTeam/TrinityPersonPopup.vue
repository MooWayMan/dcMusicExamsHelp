<!-- resources/js/components/trinityTeam/TrinityPersonPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { everyoneUnder, onTree } from '@/lib/trinityTree'
import type { TrinityPerson, TrinityStatus } from '@/types/trinityTeam'

// Add someone (no person passed), or change or remove them. Drawn fresh each
// time it opens, so it always starts from what is saved.
const props = defineProps<{
  person: TrinityPerson | null
  people: TrinityPerson[]
  statuses: TrinityStatus[]
}>()

const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({
  name: props.person?.name ?? '',
  job_title: props.person?.job_title ?? '',
  ask_about: props.person?.ask_about ?? '',
  email: props.person?.email ?? '',
  phone: props.person?.phone ?? '',
  status: props.person?.status ?? props.statuses[0].value,
  last_heard_on: props.person?.last_heard_on ?? '',
  reports_to_id: props.person?.reports_to_id ?? ('' as number | ''),
  notes: props.person?.notes ?? '',
})

// Not themselves or anyone under them, which would tie the tree in a loop.
// Whoever is saved now stays on offer even if they have since left.
const managers = computed(() => {
  const barred = props.person ? everyoneUnder(props.person.id, props.people).add(props.person.id) : new Set<number>()

  return props.people
    .filter((p) => !barred.has(p.id) && (onTree(p) || p.id === props.person?.reports_to_id))
    .map((p) => ({ value: p.id, label: p.name }))
})

const removing = ref(false)
const formId = 'trinity-person'
const whenDone = { preserveScroll: true, onSuccess: () => emit('close') }

function save() {
  if (props.person) {
form.put(`/admin/trinity-team/${props.person.id}`, whenDone)
} else {
form.post('/admin/trinity-team', whenDone)
}
}

function remove() {
  if (props.person) {
form.delete(`/admin/trinity-team/${props.person.id}`, whenDone)
}
}
</script>

<template>
  <MyModalConstructor
    open
    :title="removing ? `Remove ${person?.name}?` : person ? person.name : 'Add someone'"
    width="lg"
    @close="emit('close')"
  >
    <div v-if="removing" class="text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        This deletes them from the list for good. If they've left Trinity, keep them and change the status to Left or moved instead.
      </MyTextConstructor>
    </div>

    <form v-else :id="formId" class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
      <MyInputConstructor v-model="form.name" label="Name" size="compact" required :error="form.errors.name" />
      <MySelectConstructor v-model="form.status" label="Status" size="small" :options="statuses" required />
      <div class="sm:col-span-2">
        <MyInputConstructor v-model="form.job_title" label="Job title" size="compact" :error="form.errors.job_title" />
      </div>
      <div class="sm:col-span-2">
        <MyInputConstructor v-model="form.ask_about" label="Ask them about" size="compact" :error="form.errors.ask_about" />
      </div>
      <MySelectConstructor v-model="form.reports_to_id" label="Reports to" size="small" :options="managers" placeholder="Nobody, or not known" />
      <MyInputConstructor v-model="form.last_heard_on" type="date" label="Last heard from" size="compact" :error="form.errors.last_heard_on" />
      <MyInputConstructor v-model="form.email" type="email" label="Email" size="compact" autocomplete="off" :error="form.errors.email" />
      <MyInputConstructor v-model="form.phone" type="tel" label="Phone" size="compact" autocomplete="off" :error="form.errors.phone" />
      <div class="sm:col-span-2">
        <MyTextareaConstructor v-model="form.notes" label="Notes" size="compact" :rows="3" :error="form.errors.notes" />
      </div>
    </form>

    <template #footer>
      <template v-if="removing">
        <MyButtonConstructor variant="outline" size="small" @click="removing = false">Keep them</MyButtonConstructor>
        <MyButtonConstructor variant="danger" size="small" :disabled="form.processing" @click="remove">Remove</MyButtonConstructor>
      </template>
      <template v-else>
        <div v-if="person" class="mr-auto">
          <MyButtonConstructor variant="ghost" size="small" @click="removing = true">Remove</MyButtonConstructor>
        </div>
        <MyButtonConstructor variant="outline" size="small" @click="emit('close')">Cancel</MyButtonConstructor>
        <MyButtonConstructor type="submit" :form="formId" size="small" :disabled="form.processing">Save</MyButtonConstructor>
      </template>
    </template>
  </MyModalConstructor>
</template>
