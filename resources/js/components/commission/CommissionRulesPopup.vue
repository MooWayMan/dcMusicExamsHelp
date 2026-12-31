<!-- resources/js/components/commission/CommissionRulesPopup.vue -->
<!-- The full rules over whatever page someone is on, so reading them never means leaving it: the join form and the dashboard. -->
<script setup lang="ts">
import CommissionRulesText from '@/components/commission/CommissionRulesText.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import { formatDay } from '@/data/examFees'
import type { CommissionRules } from '@/types/commission'

defineProps<{
  open: boolean
  rules: CommissionRules
  /** The button that closes it, e.g. "Back to the form". */
  back: string
}>()

const emit = defineEmits<{ (e: 'close'): void }>()
</script>

<template>
  <MyModalConstructor
    :open="open"
    title="Teacher commission scheme rules"
    :subtitle="`Version ${rules.version}, ${formatDay(rules.date)}`"
    width="lg"
    @close="emit('close')"
  >
    <div class="flex flex-col gap-8 text-base">
      <CommissionRulesText :rules="rules" titleTag="h3" linksInNewTab />
    </div>
    <template #footer>
      <MyButtonConstructor variant="secondary" @click="emit('close')">{{ back }}</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
