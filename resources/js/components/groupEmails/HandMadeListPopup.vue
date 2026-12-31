<!-- resources/js/components/groupEmails/HandMadeListPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCheckboxConstructor from '@/components/reusables/MyCheckboxConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { EmailPerson, HandMadeList } from '@/types/groupEmails'

// Name a new list, or rename one and tick who is on it.
const props = defineProps<{ list: HandMadeList | null; people: EmailPerson[] }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const SHOWN = 60

const form = useForm({ name: props.list?.name ?? '', members: [...(props.list?.members ?? [])] })
const search = ref('')
const deleting = ref(false)
const problem = ref('')

const on = computed(() => new Set(form.members))

// People already on it come first, so a list can be checked at a glance.
const wasOn = new Set(props.list?.members ?? [])
const found = computed(() => {
  const words = search.value.trim().toLowerCase()

  return props.people
    .filter((p) => !words || `${p.name} ${p.email}`.toLowerCase().includes(words))
    .sort((a, b) => Number(wasOn.has(b.id)) - Number(wasOn.has(a.id)))
})

function tick(id: number, ticked: boolean) {
  form.members = ticked ? [...form.members, id] : form.members.filter((m) => m !== id)
}

const whenDone = {
  preserveScroll: true,
  onSuccess: () => emit('close'),
  onError: (errors: Record<string, string>) => (problem.value = errors.list ?? ''),
}

function save() {
  if (props.list) {
form.put(`/admin/email-lists/${props.list.id}`, whenDone)
} else {
form.post('/admin/email-lists', whenDone)
}
}

function remove() {
  if (props.list) {
form.delete(`/admin/email-lists/${props.list.id}`, whenDone)
}
}
</script>

<template>
  <MyModalConstructor open :title="deleting ? `Delete “${list?.name}”?` : list ? list.name : 'New list'" width="lg" @close="emit('close')">
    <div v-if="deleting" class="flex flex-col gap-3 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">Only the list goes. The people on it stay.</MyTextConstructor>
      <MyTextConstructor v-if="problem" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ problem }}</MyTextConstructor>
    </div>

    <div v-else class="flex flex-col gap-4">
      <MyInputConstructor v-model="form.name" label="Name" size="compact" :error="form.errors.name" />
      <template v-if="list">
        <MyInputConstructor v-model="search" type="search" label="Find someone" size="compact" placeholder="Name or email" />
        <div class="text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            {{ form.members.length }} on this list. Being on it doesn't override an unsubscribe.
          </MyTextConstructor>
        </div>
        <div class="flex h-72 flex-col gap-2 overflow-y-auto">
          <MyCheckboxConstructor
            v-for="p in found.slice(0, SHOWN)"
            :key="p.id"
            :modelValue="on.has(p.id)"
            :label="p.name ? `${p.name} (${p.email})` : p.email"
            @update:modelValue="tick(p.id, $event)"
          />
          <div v-if="found.length > SHOWN" class="text-sm">
            <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ found.length - SHOWN }} more. Type a name to find them.</MyTextConstructor>
          </div>
        </div>
      </template>
    </div>

    <template #footer>
      <template v-if="deleting">
        <MyButtonConstructor size="small" variant="outline" @click="deleting = false">Keep it</MyButtonConstructor>
        <MyButtonConstructor size="small" variant="danger" :disabled="form.processing" @click="remove">Delete</MyButtonConstructor>
      </template>
      <template v-else>
        <div v-if="list" class="mr-auto"><MyButtonConstructor size="small" variant="outline" @click="deleting = true">Delete</MyButtonConstructor></div>
        <MyButtonConstructor size="small" variant="outline" @click="emit('close')">Cancel</MyButtonConstructor>
        <MyButtonConstructor size="small" :disabled="form.processing || !form.name" @click="save">Save</MyButtonConstructor>
      </template>
    </template>
  </MyModalConstructor>
</template>
