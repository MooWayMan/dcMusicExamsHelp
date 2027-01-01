<!-- resources/js/components/NewsQuestion.vue -->
<script setup lang="ts">
import MyRadioConstructor from '@/components/reusables/MyRadioConstructor.vue'
import { NEWS_ANSWERS, NEWS_INCLUDES, NEWS_PROMISE } from '@/lib/newsQuestion'

// Asked on every sign-up form, and has to be answered: when it was a box to
// tick, 16 of the first 23 people missed it. Neither answer may be chosen for
// them, because a yes only counts if they gave it themselves.
defineProps<{ error?: string }>()

const answer = defineModel<string>({ required: true })
</script>

<template>
  <MyRadioConstructor
    v-model="answer"
    name="marketing_consent"
    label="Can I email you Trinity news?"
    :hint="`${NEWS_INCLUDES} ${NEWS_PROMISE}`"
    :options="NEWS_ANSWERS"
    :error="error"
    inline
    required
  />
</template>
