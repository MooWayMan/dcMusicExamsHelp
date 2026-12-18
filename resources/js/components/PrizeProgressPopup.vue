<!-- resources/js/components/PrizeProgressPopup.vue -->
<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PrizeWorkflowChecks from '@/components/PrizeWorkflowChecks.vue'
import PrizeChoiceInput from '@/components/PrizeChoiceInput.vue'
import type { PrizeRow } from '@/types/prizes'

// One prize's steps as a checklist, opened from the Prizes table. Every tick
// and the choice save as they are made; the table is fetched again only when
// this closes, so a prize moves to its new table once, however many boxes
// were ticked.
const props = defineProps<{
  prize: PrizeRow | null
  status: Record<string, boolean>
}>()

const emit = defineEmits<{ (e: 'closed'): void }>()

const checks = ref<InstanceType<typeof PrizeWorkflowChecks> | null>(null)
const choice = ref<InstanceType<typeof PrizeChoiceInput> | null>(null)
const live = ref<Record<string, boolean>>({ ...props.status })
const closing = ref(false)

watch(() => props.prize?.id, () => {
  live.value = { ...props.status }
})

// The run-out date is worked out on the server from the day Email sent was
// ticked. Ticked in this popup, that day is today.
const runsOut = computed(() => {
  const prize = props.prize
  if (! prize || ! live.value.sent || live.value.used) return '—'
  if (! prize.status.sent) return '12 months from today'
  return prize.expires_label
})

const details = computed(() => props.prize
  ? [
      { label: 'Quarter', value: props.prize.quarter_label },
      { label: 'Prize', value: props.prize.prize },
      { label: 'Amount', value: props.prize.amount_label },
      { label: 'Runs out', value: runsOut.value },
    ]
  : [])

async function close() {
  if (closing.value) return
  closing.value = true
  try {
    await choice.value?.save()
    await checks.value?.settled()
  } finally {
    closing.value = false
    emit('closed')
  }
}
</script>

<template>
  <MyModalConstructor :open="prize !== null" :title="prize?.winner ?? ''" width="sm" @close="close">
    <div v-if="prize" class="flex flex-col gap-5">
      <div class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
        <template v-for="item in details" :key="item.label">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ item.label }}</MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ item.value }}</MyTextConstructor>
        </template>
      </div>

      <div class="flex flex-col gap-2">
        <MyTextConstructor variant="button-sm" spacing="none">
          <template #myTitle>Their choice</template>
        </MyTextConstructor>
        <PrizeChoiceInput
          :key="prize.id"
          ref="choice"
          :quarter="prize.quarter"
          :year="prize.year"
          :award-key="prize.award_key"
          :winner-full-name="prize.winner"
          :initial="prize.choice"
        />
      </div>

      <div class="flex flex-col gap-3">
        <MyTextConstructor variant="button-sm" spacing="none">
          <template #myTitle>Steps</template>
        </MyTextConstructor>
        <PrizeWorkflowChecks
          :key="prize.id"
          ref="checks"
          layout="list"
          :quarter="prize.quarter"
          :year="prize.year"
          :award-key="prize.award_key"
          :winner-full-name="prize.winner"
          :steps="prize.steps"
          :initial="status"
          @saved="(next) => (live = next)"
        />
      </div>
    </div>

    <template #footer>
      <MyButtonConstructor size="small" :disabled="closing" @click="close">Done</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
