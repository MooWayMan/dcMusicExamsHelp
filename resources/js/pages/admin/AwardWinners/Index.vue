<!-- resources/js/pages/admin/AwardWinners/Index.vue -->
<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PageHeader from '@/components/reusables/PageHeader.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

interface AwardColumn {
  key: string
  title: string
}

interface AwardCell {
  state: 'won' | 'none' | 'not_done'
  names: string[]
}

interface QuarterRow {
  id: string
  quarter: number
  year: number
  quarter_label: string
  [awardKey: string]: unknown
}

const props = defineProps<{
  table: { columns: AwardColumn[]; rows: QuarterRow[] }
}>()

// Who won, whether a quarter was done, and which quarters to show are all
// decided in App\Services\AwardWinners; this only draws the cells.
const columns = computed(() => [{ key: 'quarter_label', title: 'Quarter' }, ...props.table.columns])

function cell(row: QuarterRow, key: string): AwardCell {
  return row[key] as AwardCell
}

function slotFor(key: string): string {
  return `cell-${key}`
}
</script>

<template>
  <div>
    <PageHeader
      title="Award Winners"
      subtitle="Every finished quarter and who won each award. A line means that quarter's draw or awards have not been done yet; No winner means they were done and nobody reached that band. Open a quarter to do it."
      eyebrow="Admin"
      size="compact"
    />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
      <MyTableConstructor
        :data="table.rows"
        :columns="columns"
        row-key="id"
        size="small"
        :sortable="false"
        :stack-on-mobile="false"
      >
        <template #cell-quarter_label="{ row }">
          <Link :href="`/admin/quarter-end?quarter=${row.quarter}&year=${row.year}`" class="whitespace-nowrap underline">
            <MyTextConstructor bodyVariant="inherit" alignment="left" spacing="none" textColor="text-brand-cta">
              {{ row.quarter_label }}
            </MyTextConstructor>
          </Link>
        </template>

        <template v-for="award in table.columns" :key="award.key" #[slotFor(award.key)]="{ row }">
          <div v-if="cell(row, award.key).state === 'won'" class="flex flex-col gap-1">
            <MyTextConstructor
              v-for="name in cell(row, award.key).names"
              :key="name"
              bodyVariant="inherit"
              alignment="left"
              spacing="none"
              textColor="text-brand-text"
            >
              {{ name }}
            </MyTextConstructor>
          </div>

          <MyTextConstructor
            v-else-if="cell(row, award.key).state === 'none'"
            bodyVariant="inherit"
            alignment="left"
            spacing="none"
            textColor="text-brand-text-soft"
          >
            No winner
          </MyTextConstructor>

          <MyTextConstructor v-else bodyVariant="inherit" alignment="center" spacing="none" textColor="text-brand-text-soft">
            —
          </MyTextConstructor>
        </template>
      </MyTableConstructor>
    </div>
  </div>
</template>
