<!-- resources/js/pages/admin/ClaudeJobs/Index.vue -->
<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { ExternalLink, Pencil, Play, Plus, Trash2 } from 'lucide-vue-next'
import PageHeader from '@/components/reusables/PageHeader.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import ClaudeJobForm, { type ClaudeJobRow } from '@/components/claudejobs/ClaudeJobForm.vue'
import { xsrfToken } from '@/lib/utils'

defineProps<{ jobs: ClaudeJobRow[]; canStart: boolean }>()

const adding = ref(false)
const editing = ref<number | null>(null)
const starting = ref<number | null>(null)
const results = ref<Record<number, { ok: boolean; message: string; session_url: string | null }>>({})

// Starting a job is decided and recorded in App\Services\ClaudeJobs; this only
// presses the button and shows what came back.
async function start(job: ClaudeJobRow) {
  starting.value = job.id
  try {
    const res = await fetch(`/admin/claude-jobs/${job.id}/start`, {
      method: 'POST',
      headers: { 'X-XSRF-TOKEN': xsrfToken(), 'Accept': 'application/json' },
    })
    results.value[job.id] = res.ok
      ? await res.json()
      : { ok: false, message: 'The page could not reach the server. Try again.', session_url: null }
  } catch {
    results.value[job.id] = { ok: false, message: 'The page could not reach the server. Try again.', session_url: null }
  } finally {
    starting.value = null
    router.reload({ only: ['jobs'] })
  }
}

function remove(job: ClaudeJobRow) {
  if (! window.confirm(`Take "${job.name}" off this page? The task itself stays in Claude.`)) return
  router.delete(`/admin/claude-jobs/${job.id}`, { preserveScroll: true })
}
</script>

<template>
  <div>
    <PageHeader
      title="Claude Jobs"
      subtitle="Your Claude scheduled tasks. Run now starts one straight away; it still runs on its own schedule as well."
      eyebrow="Admin"
      size="compact"
    />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 px-4 py-8 sm:px-6 lg:px-8">
      <MyCardConstructor v-if="! canStart" padding="small">
        <div class="text-sm">
          <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
            Jobs only start from the live site (musicexams.help). You can still add and edit them here.
          </MyTextConstructor>
        </div>
      </MyCardConstructor>

      <div>
        <MyButtonConstructor v-if="! adding" size="small" variant="outline" :icon="Plus" @click="adding = true">Add a job</MyButtonConstructor>
      </div>

      <MyCardConstructor v-if="adding" padding="small">
        <ClaudeJobForm @done="adding = false" />
      </MyCardConstructor>

      <MyCardConstructor v-if="jobs.length === 0 && ! adding" padding="small">
        <div class="text-sm">
          <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
            No jobs yet. Add one with the URL and token Claude gives you for a task.
          </MyTextConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor v-for="job in jobs" :key="job.id" padding="small">
        <ClaudeJobForm v-if="editing === job.id" :job="job" @done="editing = null" />

        <div v-else class="flex flex-col gap-3">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
              <MyTextConstructor variant="button-lg" spacing="none">
                <template #myTitle>{{ job.name }}</template>
              </MyTextConstructor>
              <div class="text-sm">
                <MyTextConstructor v-if="job.schedule_label" bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
                  Runs by itself: {{ job.schedule_label }}
                </MyTextConstructor>
                <MyTextConstructor v-if="job.description" bodyVariant="inherit" spacing="none" textColor="text-brand-text">
                  {{ job.description }}
                </MyTextConstructor>
              </div>
            </div>

            <div class="flex gap-2">
              <MyButtonConstructor size="small" :icon="Play" :disabled="! canStart || ! job.has_token || starting !== null" @click="start(job)">Run now</MyButtonConstructor>
              <MyButtonConstructor size="small" variant="outline" :icon="Pencil" @click="editing = job.id">Edit</MyButtonConstructor>
              <MyButtonConstructor size="small" variant="outline" :icon="Trash2" @click="remove(job)">Remove</MyButtonConstructor>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-3 text-xs">
            <MyTextConstructor v-if="! job.has_token" bodyVariant="inherit" spacing="none" textColor="text-brand-accent">
              Needs its token before Run now works: press Edit and paste it in.
            </MyTextConstructor>
            <MyTextConstructor v-else-if="starting === job.id" bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
              Asking Claude to start it…
            </MyTextConstructor>
            <MyTextConstructor v-else-if="results[job.id]" bodyVariant="inherit" spacing="none" :textColor="results[job.id].ok ? 'text-brand-accent' : 'text-brand-danger'">
              {{ results[job.id].ok ? 'Started. You will get its message when it finishes.' : results[job.id].message }}
            </MyTextConstructor>
            <MyTextConstructor v-else-if="job.last_started_label" bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
              Last started from here {{ job.last_started_label }}{{ job.last_started_by ? ` by ${job.last_started_by}` : '' }}{{ job.last_error ? `: ${job.last_error}` : '' }}
            </MyTextConstructor>

            <a v-if="job.last_session_url && starting !== job.id" :href="job.last_session_url" target="_blank" rel="noopener">
              <MyButtonConstructor size="small" variant="outline" :icon="ExternalLink">Watch it in Claude</MyButtonConstructor>
            </a>
          </div>
        </div>
      </MyCardConstructor>
    </div>
  </div>
</template>
