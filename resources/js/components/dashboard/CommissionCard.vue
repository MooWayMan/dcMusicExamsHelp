<!-- resources/js/components/dashboard/CommissionCard.vue -->
<!--
  CommissionCard: a scheme member's commission. Three totals, then every exam
  with what it earns and where it has got to. The sums are
  App\Services\CommissionLedger; this only draws them.
-->
<script setup lang="ts">
import { computed } from 'vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { usePagination } from '@/composables/usePagination'
import { formatPence } from '@/lib/commission'
import type { CommissionState, CommissionSummary } from '@/types/commission'

const props = defineProps<{ commission: CommissionSummary }>()

const LABELS: Record<CommissionState, string> = {
  check: 'Being checked',
  waiting: 'Waiting',
  confirmed: 'Confirmed: to be paid',
  paid: 'Paid',
  too_few: 'Not enough pupils yet',
  not_counted: 'Doesn’t count',
}

const totals = computed(() => [
  { label: 'Waiting', pence: props.commission.waiting },
  { label: 'To be paid', pence: props.commission.due },
  { label: 'Paid', pence: props.commission.paid },
])

const rows = computed(() => props.commission.rows.map((r) => ({
  ...r,
  amount: r.pence ? formatPence(r.pence) : '—',
  // "Paid 26 Feb 2027" says it all; the others get a word, then the reason.
  status: r.state === 'paid' ? r.note : [LABELS[r.state], r.note].filter(Boolean).join('. '),
})))

const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(() => rows.value, { perPage: 10, scrollToTop: false })

const columns = [
  { key: 'candidate', title: 'Pupil' },
  { key: 'exam', title: 'Exam' },
  { key: 'exam_date', title: 'Date' },
  { key: 'amount', title: 'Commission', align: 'right' as const },
  { key: 'status', title: 'Status' },
]
</script>

<template>
  <MyCardConstructor :title="`Your commission for ${commission.year}`" class="mb-6">
    <div class="grid grid-cols-3 gap-3">
      <div v-for="item in totals" :key="item.label" class="rounded-lg bg-brand-surface-soft px-3 py-3 text-center">
        <div class="text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" alignment="center" spacing="none">{{ item.label }}</MyTextConstructor>
        </div>
        <div class="text-xl font-bold">
          <MyTextConstructor bodyVariant="inherit" alignment="center" spacing="none">{{ formatPence(item.pence) }}</MyTextConstructor>
        </div>
      </div>
    </div>

    <MyTableConstructor v-if="rows.length" :data="paged" :columns="columns" rowKey="id" size="small" :sortable="false" bare />
    <MyPaginationConstructor
      v-if="rows.length"
      :page="page"
      :pageCount="pageCount"
      :showingFrom="showingFrom"
      :showingTo="showingTo"
      :total="total"
      noun="exam"
      @update:page="goToPage"
    />

    <div class="text-sm">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        <template v-if="!rows.length">Your pupils' {{ commission.year }} exams appear here once I've added them from Trinity's records.</template>
        I pay once a month, when you have £{{ commission.minimum / 100 }} or more to come. Is a pupil missing? Email me their name at
        <a href="mailto:musicexams@musicexams.help" class="font-semibold text-brand-accent-dark underline">musicexams@musicexams.help</a>.
      </MyTextConstructor>
    </div>
  </MyCardConstructor>
</template>
