<!-- resources/js/components/commission/admin/CommissionPayList.vue -->
<script setup lang="ts">
import { computed, ref } from 'vue'
import CommissionPayPopup from '@/components/commission/admin/CommissionPayPopup.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { formatPence } from '@/lib/commission'
import type { CommissionToPay } from '@/types/commission'

// Who is owed commission now. Small amounts stay listed, marked as carrying
// over, so someone who leaves can still be paid.
const props = defineProps<{ toPay: CommissionToPay[]; today: string; minimum: number }>()

const paying = ref<CommissionToPay | null>(null)

const rows = computed(() => props.toPay.map((p) => ({
  ...p,
  count: p.exams.length,
  amount: formatPence(p.due),
  status: p.due >= props.minimum ? 'Ready to pay' : 'Carries over',
})))

const readyTotal = computed(() => props.toPay.filter((p) => p.due >= props.minimum).reduce((sum, p) => sum + p.due, 0))

const columns = [
  { key: 'name', title: 'Pay' },
  { key: 'count', title: 'Exams' },
  { key: 'amount', title: 'Amount', align: 'right' as const },
  { key: 'status', title: '' },
  { key: 'action', title: '' },
]
</script>

<template>
  <MyCardConstructor :title="readyTotal ? `To pay: ${formatPence(readyTotal)}` : 'To pay'">
    <MyTableConstructor v-if="rows.length" :data="rows" :columns="columns" rowKey="key" size="small" :sortable="false" bare>
      <template #cell-action="{ row }">
        <MyButtonConstructor v-if="row.due > 0" size="small" :variant="row.due >= minimum ? 'primary' : 'outline'" @click="paying = row">
          {{ row.due >= minimum ? 'Pay' : 'Pay anyway' }}
        </MyButtonConstructor>
      </template>
    </MyTableConstructor>
    <div v-else class="text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        Nothing to pay yet. An exam appears here once its month has ended and its Trinity order is marked paid in Reconciliation.
      </MyTextConstructor>
    </div>
    <CommissionPayPopup :payee="paying" :today="today" :minimum="minimum" @close="paying = null" />
  </MyCardConstructor>
</template>
