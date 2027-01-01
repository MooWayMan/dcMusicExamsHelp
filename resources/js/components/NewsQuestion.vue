<!-- resources/js/components/NewsQuestion.vue -->
<script setup lang="ts">
import { computed } from 'vue'
import MyRadioConstructor from '@/components/reusables/MyRadioConstructor.vue'
import { NEWS_ANSWERS, NEWS_INCLUDES, NEWS_PROMISE } from '@/lib/newsQuestion'

// Asked on every sign-up form, and has to be answered: when it was a box to
// tick, 16 of the first 23 people missed it. Neither answer may be chosen for
// them, because a yes only counts if they gave it themselves.
const props = defineProps<{
  error?: string
  /** What a no still gets them, where it isn't the usual exam emails. */
  noLabel?: string
  /** One under the other, for a narrow form. */
  stacked?: boolean
}>()

const answer = defineModel<string>({ required: true })

const answers = computed(() =>
  NEWS_ANSWERS.map((a) => (a.value === '0' && props.noLabel ? { ...a, label: props.noLabel } : a)),
)
</script>

<template>
  <MyRadioConstructor
    v-model="answer"
    name="marketing_consent"
    label="Can I email you Trinity news?"
    :hint="`${NEWS_INCLUDES} ${NEWS_PROMISE}`"
    :options="answers"
    :error="error"
    :inline="!stacked"
    required
  />
</template>
