<!-- resources/js/components/PrizeChoiceInput.vue -->
<script setup lang="ts">
import { ref, watch } from 'vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import { xsrfToken } from '@/lib/utils'

// What one winner asked for when they claimed, e.g. "Amazon voucher". Saved
// when the box loses focus or Enter is pressed; the only place that posts to
// /admin/prizes/choice (guard-tested).
const props = defineProps<{
  quarter: number
  year: number
  awardKey: string
  winnerFullName: string
  initial: string | null
}>()

const emit = defineEmits<{ (e: 'saved', choice: string | null): void }>()

const value = ref(props.initial ?? '')
let saved = props.initial ?? ''

watch(() => props.initial, (next) => {
  value.value = next ?? ''
  saved = next ?? ''
})

let inFlight: Promise<void> | null = null

// Also called by the Prizes popup before it closes, so a choice typed and
// not yet blurred is saved before the list is fetched again.
async function save(): Promise<void> {
  if (inFlight) await inFlight
  const choice = String(value.value).trim()
  if (choice === saved) return
  inFlight = post(choice)
  try {
    await inFlight
  } finally {
    inFlight = null
  }
}

defineExpose({ save })

async function post(choice: string): Promise<void> {
  try {
    const res = await fetch('/admin/prizes/choice', {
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
        prize_choice: choice,
      }),
    })
    if (! res.ok) throw new Error('Save failed')
    const data = await res.json()
    saved = data?.prize_choice ?? ''
    value.value = saved
    emit('saved', data?.prize_choice ?? null)
  } catch (e) {
    value.value = saved
    console.error('Failed to save prize choice', e)
  }
}
</script>

<template>
  <div class="w-44">
    <MyInputConstructor
      v-model="value"
      size="compact"
      placeholder="e.g. Amazon voucher"
      :aria-label="`What ${winnerFullName} chose`"
      @blur="save"
      @enter="save"
    />
  </div>
</template>
