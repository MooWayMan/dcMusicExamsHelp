<!-- resources/js/components/groupEmails/SaidNoPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { ListedPerson } from '@/types/groupEmails'

// Asks first, because a no can't be taken back from here: only they can say yes again.
const props = defineProps<{ person: ListedPerson }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({})

function save() {
  form.post(`/admin/email-lists/said-no/${props.person.personId}`, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
  <MyModalConstructor open :title="`Take ${person.name || person.email} off?`" width="sm" @close="emit('close')">
    <div class="flex flex-col gap-4 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">{{ person.email }} won't get any more group emails from you.</MyTextConstructor>
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">You can't undo this here. Only they can sign up again.</MyTextConstructor>
    </div>
    <template #footer>
      <MyButtonConstructor size="small" variant="outline" @click="emit('close')">Cancel</MyButtonConstructor>
      <MyButtonConstructor size="small" :disabled="form.processing" @click="save">Yes, take them off</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
