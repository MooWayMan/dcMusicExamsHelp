<!-- resources/js/components/commission/admin/CommissionChecks.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import type { CommissionToCheck } from '@/types/commission'

// Exams the sums could not settle. Nothing here is paid until Paul decides.
defineProps<{ toCheck: CommissionToCheck[] }>()

const saving = ref(false)

const columns = [
  { key: 'candidate', title: 'Pupil' },
  { key: 'exam', title: 'Exam' },
  { key: 'exam_date', title: 'Date' },
  { key: 'member', title: 'Would go to' },
  { key: 'why', title: 'Why' },
  { key: 'action', title: '' },
]

function decide(id: number, decision: 'count' | 'skip') {
  router.put(`/admin/commission-entries/${id}`, { decision }, {
    onStart: () => { saving.value = true },
    onFinish: () => { saving.value = false },
  })
}
</script>

<template>
  <MyCardConstructor :title="toCheck.length === 1 ? 'Please check 1 exam' : `Please check ${toCheck.length} exams`">
    <MyTableConstructor :data="toCheck" :columns="columns" rowKey="id" size="small" :sortable="false" bare>
      <template #cell-action="{ row }">
        <div class="flex flex-wrap gap-2">
          <MyButtonConstructor v-if="row.can_count" size="small" variant="primary" :disabled="saving" @click="decide(row.id, 'count')">Count it</MyButtonConstructor>
          <MyButtonConstructor size="small" variant="outline" :disabled="saving" @click="decide(row.id, 'skip')">Don't count</MyButtonConstructor>
        </div>
      </template>
    </MyTableConstructor>
  </MyCardConstructor>
</template>
