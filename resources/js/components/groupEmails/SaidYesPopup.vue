<!-- resources/js/components/groupEmails/SaidYesPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { NEWS_INCLUDES } from '@/lib/newsQuestion'
import type { EmailPerson } from '@/types/groupEmails'

// Writes down that someone told Paul they'd like news. How and when is the proof.
const props = defineProps<{ person: EmailPerson; ways: SelectOption<string>[] }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({ how: '' })

function save() {
  form.post(`/admin/email-lists/said-yes/${props.person.id}`, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
  <MyModalConstructor open :title="`Did ${person.name || person.email} say yes?`" width="sm" @close="emit('close')">
    <div class="flex flex-col gap-4 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">Only save this if they've told you they'd like your Trinity news.</MyTextConstructor>
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">That means: {{ NEWS_INCLUDES }}</MyTextConstructor>
      <MySelectConstructor v-model="form.how" label="How did they tell you?" size="small" placeholder="Choose" :options="ways" required />
      <MyTextConstructor v-if="form.errors.how" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ form.errors.how }}</MyTextConstructor>
    </div>
    <template #footer>
      <MyButtonConstructor size="small" variant="outline" @click="emit('close')">Cancel</MyButtonConstructor>
      <MyButtonConstructor size="small" :disabled="form.processing || !form.how" @click="save">They said yes</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
