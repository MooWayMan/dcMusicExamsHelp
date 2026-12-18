<!-- resources/js/components/claudejobs/ClaudeJobForm.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

export interface ClaudeJobRow {
  id: number
  name: string
  description: string | null
  schedule_label: string | null
  trigger_id: string
  has_token: boolean
  last_started_label: string | null
  last_started_by: string | null
  last_session_url: string | null
  last_error: string | null
}

// Add a job (no job given) or change one. The token is never sent to the page:
// on a job that already has one, a blank token box keeps it.
const props = defineProps<{ job?: ClaudeJobRow }>()
const emit = defineEmits<{ (e: 'done'): void }>()

const form = useForm({
  name: props.job?.name ?? '',
  description: props.job?.description ?? '',
  schedule_label: props.job?.schedule_label ?? '',
  trigger: props.job?.trigger_id ?? '',
  token: '',
})

function submit() {
  const options = { preserveScroll: true, onSuccess: () => emit('done') }
  if (props.job) {
    form.put(`/admin/claude-jobs/${props.job.id}`, options)
  } else {
    form.post('/admin/claude-jobs', options)
  }
}
</script>

<template>
  <form class="flex flex-col gap-3" @submit.prevent="submit">
    <MyInputConstructor v-model="form.name" size="compact" label="Name" placeholder="Prize claims" :error="form.errors.name" />
    <MyInputConstructor
      v-model="form.trigger"
      size="compact"
      label="URL from Claude"
      placeholder="https://api.anthropic.com/v1/claude_code/routines/trig_…/fire"
      :error="form.errors.trigger"
    />
    <MyInputConstructor
      v-model="form.token"
      type="password"
      size="compact"
      :label="job?.has_token ? 'Token (leave blank to keep the saved one)' : 'Token from Claude'"
      placeholder="sk-ant-oat01-…"
      autocomplete="off"
      :error="form.errors.token"
    />
    <MyInputConstructor v-model="form.schedule_label" size="compact" label="When it runs by itself" placeholder="Thursdays 18:54" :error="form.errors.schedule_label" />
    <MyTextareaConstructor v-model="form.description" size="compact" :rows="2" label="What it does" :error="form.errors.description" />

    <div class="text-xs">
      <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
        In Claude: open the task at claude.ai/code/routines, Add another trigger, API, Generate token. Copy the URL and the token shown there (the token is shown once).
      </MyTextConstructor>
    </div>

    <div class="flex gap-2">
      <MyButtonConstructor type="submit" size="small" :disabled="form.processing">Save</MyButtonConstructor>
      <MyButtonConstructor size="small" variant="outline" @click="emit('done')">Cancel</MyButtonConstructor>
    </div>
  </form>
</template>
