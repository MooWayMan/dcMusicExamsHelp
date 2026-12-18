<!-- resources/js/components/PrizeWorkflowChecks.vue -->
<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { CheckCircle2 } from 'lucide-vue-next'
import MyCheckboxConstructor from '@/components/reusables/MyCheckboxConstructor.vue'
import { xsrfToken } from '@/lib/utils'

export interface PrizeWorkflowStep {
  key: string
  label: string
}

// The tick boxes for one prize. Quarter End and the Prizes table show them in
// a row; the Prizes popup shows them as a checklist (layout="list"). Every
// tick saves at once.
const props = withDefaults(defineProps<{
  quarter: number
  year: number
  awardKey: string
  winnerFullName: string
  steps: PrizeWorkflowStep[]
  initial?: Record<string, boolean>
  layout?: 'inline' | 'list'
}>(), {
  initial: () => ({}),
  layout: 'inline',
})

const emit = defineEmits<{ (e: 'saved', status: Record<string, boolean>, step: string): void }>()

const status = ref<Record<string, boolean>>({ ...(props.initial ?? {}) })

watch(() => props.initial, (next) => {
  status.value = { ...(next ?? {}) }
})

const allDone = computed(() => props.steps.length > 0 && props.steps.every((s) => status.value[s.key]))

const pending = new Set<Promise<void>>()

function toggle(step: string, value: boolean) {
  const run = save(step, value)
  pending.add(run)
  run.finally(() => pending.delete(run))
}

// Resolves once every tick still on its way to the server has landed, so the
// Prizes popup can wait before the list is fetched again.
function settled(): Promise<unknown> {
  return Promise.allSettled([...pending])
}

defineExpose({ settled })

async function save(step: string, value: boolean) {
  status.value = { ...status.value, [step]: value }

  try {
    const res = await fetch('/admin/quarter-end/toggle-workflow', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': xsrfToken(),
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        quarter: props.quarter,
        year: props.year,
        award_key: props.awardKey,
        winner_full_name: props.winnerFullName,
        step,
        value,
      }),
    })
    if (! res.ok) throw new Error('Toggle failed')
    const data = await res.json()
    if (data?.status) {
      status.value = data.status
      emit('saved', data.status, step)
    }
  } catch (e) {
    status.value = { ...status.value, [step]: ! value }
    console.error('Failed to save workflow step', e)
  }
}
</script>

<template>
  <div v-if="layout === 'list'" class="flex flex-col gap-3">
    <MyCheckboxConstructor
      v-for="step in steps"
      :key="step.key"
      :model-value="!!status[step.key]"
      :label="step.label"
      @update:model-value="(ticked: boolean) => toggle(step.key, ticked)"
    />
  </div>

  <div v-else class="basis-full mt-1 flex flex-wrap items-center gap-3 text-xs text-brand-text">
    <span class="font-semibold">Progress:</span>
    <label v-for="step in steps" :key="step.key" class="inline-flex cursor-pointer items-center gap-1.5">
      <input
        type="checkbox"
        :checked="!!status[step.key]"
        class="rounded border-brand-border accent-brand-accent"
        @change="toggle(step.key, ! status[step.key])"
      >
      <span>{{ step.label }}</span>
    </label>
    <span v-if="allDone" class="ml-auto inline-flex items-center gap-1 rounded-full bg-brand-success/20 px-2 py-0.5 font-semibold text-brand-success">
      <CheckCircle2 class="h-3 w-3" /> All done
    </span>
  </div>
</template>
