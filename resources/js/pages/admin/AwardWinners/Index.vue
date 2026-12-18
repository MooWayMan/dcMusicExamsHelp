<!-- resources/js/pages/admin/AwardWinners/Index.vue -->
<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import PageHeader from '@/components/reusables/PageHeader.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

interface AwardGroup {
  title: string
  awards: { key: string; label: string }[]
}

interface AwardWinner {
  name: string
  stage_label: string
  needs_paul: boolean
  choice: string | null
}

interface AwardCell {
  state: 'won' | 'none' | 'not_done'
  winners: AwardWinner[]
}

interface QuarterRow {
  id: string
  quarter: number
  year: number
  quarter_label: string
  [awardKey: string]: unknown
}

defineProps<{
  table: { groups: AwardGroup[]; rows: QuarterRow[] }
}>()

// Who won, where each prize has got to, whether a quarter was done, and which
// quarters to show are all decided in App\Services\AwardWinners (progress from
// PrizeLedger, the same as the Prizes page); this only draws them.
function cell(row: QuarterRow, key: string): AwardCell {
  return row[key] as AwardCell
}
</script>

<template>
  <div>
    <PageHeader
      title="Award Winners"
      subtitle="Who won what, every quarter, and where each prize has got to. A line means not done yet."
      eyebrow="Admin"
      size="compact"
    />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 px-4 py-8 sm:px-6 lg:px-8">
      <MyCardConstructor v-if="table.rows.length === 0">
        <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
          No draws or awards recorded yet.
        </MyTextConstructor>
      </MyCardConstructor>

      <MyCardConstructor v-for="row in table.rows" :key="row.id" padding="small">
        <div class="flex flex-col gap-4">
          <div class="flex items-center justify-between gap-3">
            <MyTextConstructor variant="button-lg" spacing="none">
              <template #myTitle>{{ row.quarter_label }}</template>
            </MyTextConstructor>

            <Link :href="`/admin/quarter-end?quarter=${row.quarter}&year=${row.year}`">
              <MyButtonConstructor size="small" variant="outline" :icon="ArrowRight">Quarter End</MyButtonConstructor>
            </Link>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div v-for="group in table.groups" :key="group.title" class="flex flex-col gap-3">
              <MyTextConstructor variant="eyebrow" spacing="none" textColor="text-brand-text-soft">
                <template #myTitle>{{ group.title }}</template>
              </MyTextConstructor>

              <div v-for="award in group.awards" :key="award.key" class="flex flex-col gap-0.5 text-sm">
                <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
                  {{ award.label }}
                </MyTextConstructor>

                <template v-if="cell(row, award.key).state === 'won'">
                  <div v-for="winner in cell(row, award.key).winners" :key="winner.name" class="flex flex-col">
                    <MyTextConstructor bodyVariant="inherit" spacing="none" textColor="text-brand-text">
                      {{ winner.name }}
                    </MyTextConstructor>
                    <div class="text-xs">
                      <MyTextConstructor
                        bodyVariant="inherit"
                        spacing="none"
                        :textColor="winner.needs_paul ? 'text-brand-accent' : 'text-brand-text-soft'"
                      >
                        {{ winner.stage_label }}
                      </MyTextConstructor>
                      <MyTextConstructor v-if="winner.choice" bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
                        Chose: {{ winner.choice }}
                      </MyTextConstructor>
                    </div>
                  </div>
                </template>

                <MyTextConstructor
                  v-else-if="cell(row, award.key).state === 'none'"
                  bodyVariant="inherit"
                  spacing="none"
                  textColor="text-brand-text-soft"
                >
                  No winner
                </MyTextConstructor>

                <MyTextConstructor v-else bodyVariant="inherit" spacing="none" textColor="text-brand-text-soft">
                  —
                </MyTextConstructor>
              </div>
            </div>
          </div>
        </div>
      </MyCardConstructor>
    </div>
  </div>
</template>
