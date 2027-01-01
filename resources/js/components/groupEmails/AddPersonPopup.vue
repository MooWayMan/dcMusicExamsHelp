<!-- resources/js/components/groupEmails/AddPersonPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { NEWS_INCLUDES } from '@/lib/newsQuestion'

// Adds someone the site has never met, such as a teacher who wrote in, once
// they've told Paul they'd like news.
defineProps<{ ways: SelectOption<string>[]; roles: SelectOption<string>[] }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({ name: '', email: '', role: 'teacher', how: '' })

function save() {
  form.post('/admin/email-lists/add', { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
  <MyModalConstructor open title="Add someone" width="sm" @close="emit('close')">
    <div class="flex flex-col gap-4 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">Only add someone who has told you they'd like your Trinity news.</MyTextConstructor>
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">That means: {{ NEWS_INCLUDES }}</MyTextConstructor>
      <MyInputConstructor v-model="form.name" label="Name" size="compact" autocomplete="off" :error="form.errors.name" required />
      <MyInputConstructor v-model="form.email" type="email" label="Email" size="compact" autocomplete="off" :error="form.errors.email" required />
      <MySelectConstructor v-model="form.role" label="Who are they?" size="small" :options="roles" required />
      <MySelectConstructor v-model="form.how" label="How did they tell you?" size="small" placeholder="Choose" :options="ways" required />
      <MyTextConstructor v-if="form.errors.how" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ form.errors.how }}</MyTextConstructor>
    </div>
    <template #footer>
      <MyButtonConstructor size="small" variant="outline" @click="emit('close')">Cancel</MyButtonConstructor>
      <MyButtonConstructor size="small" :disabled="form.processing || !form.name || !form.email || !form.how" @click="save">Add them</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
