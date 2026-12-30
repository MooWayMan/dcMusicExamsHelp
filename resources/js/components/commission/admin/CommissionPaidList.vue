<!-- resources/js/components/commission/admin/CommissionPaidList.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { usePagination } from '@/composables/usePagination'
import { formatPence } from '@/lib/commission'
import type { CommissionPaidRow } from '@/types/commission'

// Every payment recorded, newest first, with an undo for a mistaken press.
const props = defineProps<{ paid: CommissionPaidRow[] }>()

const rows = computed(() => props.paid.map((p) => ({ ...p, amount: formatPence(p.total) })))
const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(() => rows.value)

const undoing = ref<CommissionPaidRow | null>(null)
const saving = ref(false)

const columns = [
  { key: 'paid_on', title: 'Paid on' },
  { key: 'name', title: 'To' },
  { key: 'amount', title: 'Amount', align: 'right' as const },
  { key: 'action', title: '' },
]

function undo() {
  if (!undoing.value) return
  router.delete(`/admin/commission-payments/${undoing.value.id}`, {
    onStart: () => { saving.value = true },
    onFinish: () => { saving.value = false },
    onSuccess: () => { undoing.value = null },
  })
}
</script>

<template>
  <MyCardConstructor title="Paid">
    <MyTableConstructor :data="paged" :columns="columns" rowKey="id" size="small" :sortable="false" bare>
      <template #cell-action="{ row }">
        <MyButtonConstructor size="small" variant="outline" @click="undoing = row">Undo</MyButtonConstructor>
      </template>
    </MyTableConstructor>
    <MyPaginationConstructor
      :page="page"
      :pageCount="pageCount"
      :showingFrom="showingFrom"
      :showingTo="showingTo"
      :total="total"
      noun="payment"
      @update:page="goToPage"
    />
    <MyModalConstructor :open="undoing !== null" title="Undo this payment?" width="sm" @close="undoing = null">
      <div v-if="undoing" class="text-base">
        <MyTextConstructor bodyVariant="inherit" spacing="none">
          Only do this if you pressed the button by mistake. The record of {{ formatPence(undoing.total) }} to {{ undoing.name }} is deleted and
          the exams go back on the list. It doesn't get any money back, and they have already had the email.
        </MyTextConstructor>
      </div>
      <template #footer>
        <MyButtonConstructor variant="outline" size="small" @click="undoing = null">Keep it</MyButtonConstructor>
        <MyButtonConstructor variant="danger" size="small" :disabled="saving" @click="undo">Undo payment</MyButtonConstructor>
      </template>
    </MyModalConstructor>
  </MyCardConstructor>
</template>
