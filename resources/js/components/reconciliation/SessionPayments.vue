<!-- resources/js/components/reconciliation/SessionPayments.vue -->
<script setup lang="ts">
// One Rock & Pop session on a remittance: who each booking pays for, and who
// Trinity has not paid for yet. App\Services\BookingMatcher suggests the
// pupils; any line can be changed before it is saved.
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyCheckboxConstructor from '@/components/reusables/MyCheckboxConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { formatPence } from '@/lib/commission'
import { differencePence, toggled } from '@/lib/remittanceMatches'
import type { RemittanceSession, SessionLine, SessionMatches } from '@/types/reconciliation'

const props = defineProps<{ session: RemittanceSession }>()
const matches = defineModel<SessionMatches>({ required: true })

const changing = ref<number | null>(null)

const columns = [
  { key: 'booking_number', title: 'Booking' },
  { key: 'booked_on', title: 'Booked' },
  { key: 'paid', title: 'Paid', align: 'right' as const },
  { key: 'names', title: 'For' },
  { key: 'status', title: 'Match' },
  { key: 'action', title: '' },
]

const pounds = (amount: number) => formatPence(Math.round(amount * 100))
const chosen = (line: SessionLine) => (line.already_paid ? line.entry_ids : (matches.value[line.key] ?? []))

function statusOf(line: SessionLine): { text: string; look: boolean } {
  if (line.already_paid) return { text: 'Already paid', look: false }
  const ids = chosen(line)
  if (ids.length === 0) return { text: 'Choose who this is for', look: true }
  const difference = differencePence(line, props.session, ids)
  if (difference !== 0) return { text: `${formatPence(Math.abs(difference))} ${difference > 0 ? 'less' : 'more'} than expected`, look: true }
  const asSuggested = ids.length === line.entry_ids.length && ids.every((id) => line.entry_ids.includes(id))
  if (!asSuggested) return { text: 'Chosen by you', look: false }
  return line.certainty === 'sure' ? { text: 'Matched', look: false } : { text: 'Please check', look: true }
}

const rows = computed(() => props.session.lines.map((line) => ({
  ...line,
  booked_on: line.booked_on ?? '—',
  paid: pounds(line.amount),
  names: props.session.pupils.filter((p) => chosen(line).includes(p.id)).map((p) => p.name).join(', ') || '—',
  status: statusOf(line),
})))

const line = computed(() => props.session.lines.find((l) => l.key === changing.value) ?? null)
const unpaid = computed(() => props.session.pupils.filter((p) => !p.paid))
const takenElsewhere = (id: number) => Object.entries(matches.value).some(([k, ids]) => Number(k) !== changing.value && ids.includes(id))

const paidNow = computed(() => props.session.lines.filter((l) => !l.already_paid).flatMap((l) => chosen(l)))
const missing = computed(() => unpaid.value.filter((p) => !paidNow.value.includes(p.id)))
const paidTotal = computed(() => props.session.pupils.length - missing.value.length)
const missingPence = computed(() => missing.value.reduce((sum, p) => sum + Math.round(p.commission * 100), 0))
</script>

<template>
  <MyCardConstructor :title="`Rock & Pop session ${session.order_number}: ${paidTotal} of ${session.pupils.length} pupils paid after this PDF`">
    <MyTableConstructor :data="rows" :columns="columns" rowKey="key" size="small" :sortable="false" bare>
      <template #cell-status="{ row }">
        <span :class="row.status.look ? 'font-semibold text-brand-accent' : 'text-brand-text-soft'">{{ row.status.text }}</span>
      </template>
      <template #cell-action="{ row }">
        <MyButtonConstructor v-if="!row.already_paid" size="small" variant="outline" @click="changing = changing === row.key ? null : row.key">
          Change
        </MyButtonConstructor>
      </template>
    </MyTableConstructor>

    <div v-if="line" class="space-y-3 text-sm">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        Who does booking {{ line.booking_number }} ({{ pounds(line.amount) }}) pay for?
      </MyTextConstructor>
      <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        <MyCheckboxConstructor
          v-for="pupil in unpaid"
          :key="pupil.id"
          :modelValue="chosen(line).includes(pupil.id)"
          :label="`${pupil.name}, ${pupil.exam}, ${pounds(pupil.commission)}${takenElsewhere(pupil.id) ? ' (on another booking)' : ''}`"
          @update:modelValue="(on: boolean) => { if (line) matches = toggled(matches, line.key, pupil.id, on) }"
        />
      </div>
      <MyButtonConstructor size="small" variant="primary" @click="changing = null">Done</MyButtonConstructor>
    </div>

    <div class="text-sm">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        <template v-if="missing.length">
          Not paid yet, {{ formatPence(missingPence) }}: {{ missing.map((p) => p.name).join(', ') }}.
        </template>
        <template v-else>Trinity has paid for every pupil in this session.</template>
      </MyTextConstructor>
    </div>
  </MyCardConstructor>
</template>
