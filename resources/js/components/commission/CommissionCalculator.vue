<!-- resources/js/components/commission/CommissionCalculator.vue -->
<!-- Pick how many pupils at each digital grade; shows the commission. Sits on a dark section. -->
<script setup lang="ts">
import { computed, ref } from 'vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { GradeFee } from '@/data/examFees'
import { commissionPence, formatPence, totalCommissionPence } from '@/lib/commission'

const props = defineProps<{
  rows: GradeFee[]
  percent: number
  year: number
}>()

const MAX_PUPILS = 40
const options = Array.from({ length: MAX_PUPILS + 1 }, (_, n) => ({ value: n, label: String(n) }))

// Starts with a small example, so the total is never a blank £0.00.
const counts = ref<number[]>(props.rows.map((_, i) => (i === 1 || i === 3 ? 2 : i === 5 ? 1 : 0)))

const pupils = computed(() => counts.value.reduce((a, b) => a + b, 0))
const total = computed(() => formatPence(totalCommissionPence(props.rows, counts.value, props.percent)))
</script>

<template>
  <div class="grid gap-10 lg:grid-cols-[1fr_20rem] lg:items-start">
    <div>
      <MyTextConstructor variant="subheading" fontFamily="display" textColor="text-white" titleTag="h2" spacing="none">
        <template #myTitle>What would you earn?</template>
      </MyTextConstructor>
      <div class="mt-3 text-lg">
        <MyTextConstructor bodyVariant="inherit" textColor="text-white/80" spacing="none">
          Choose how many pupils you might enter at each digital practical grade in {{ year }}.
        </MyTextConstructor>
      </div>

      <div class="mt-6 grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
        <div
          v-for="(row, i) in rows"
          :key="row.grade"
          class="flex items-center justify-between gap-4 border-t border-white/20 py-3"
        >
          <div>
            <div class="text-lg font-semibold">
              <MyTextConstructor bodyVariant="inherit" textColor="text-white" spacing="none">{{ row.grade }}</MyTextConstructor>
            </div>
            <div class="text-base">
              <MyTextConstructor bodyVariant="inherit" textColor="text-white/80" spacing="none">
                {{ formatPence(commissionPence(row.fee, percent)) }} each
              </MyTextConstructor>
            </div>
          </div>
          <div class="w-20 shrink-0">
            <MySelectConstructor v-model="counts[i]" :options="options" :ariaLabel="`Pupils at ${row.grade}`" tone="glass" />
          </div>
        </div>
      </div>
    </div>

    <MyCardConstructor padding="large" aria-live="polite">
      <div class="text-lg font-semibold">
        <MyTextConstructor bodyVariant="inherit" spacing="none">{{ pupils === 1 ? '1 pupil' : `${pupils} pupils` }}</MyTextConstructor>
      </div>
      <MyTextConstructor variant="heading" fontFamily="display" textColor="!text-brand-accent-dark" spacing="none" class="mt-1 tabular-nums">
        <template #myTitle>{{ total }}</template>
      </MyTextConstructor>
      <div class="mt-1 text-lg font-semibold">
        <MyTextConstructor bodyVariant="inherit" spacing="none">commission for you</MyTextConstructor>
      </div>
      <div class="mt-5 border-t border-brand-border pt-4 text-base">
        <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="tight">
          {{ percent }}% of Trinity's {{ year }} UK digital fees, not counting any admin fee you add yourself. Digital
          diplomas earn {{ percent }}% too. Theory exams aren't included.
        </MyTextConstructor>
      </div>
    </MyCardConstructor>
  </div>
</template>
