<!-- resources/js/pages/admin/CommissionMembers/Index.vue -->
<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import CommissionChecks from '@/components/commission/admin/CommissionChecks.vue'
import CommissionPaidList from '@/components/commission/admin/CommissionPaidList.vue'
import CommissionPayList from '@/components/commission/admin/CommissionPayList.vue'
import CommissionSignUps from '@/components/commission/admin/CommissionSignUps.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import type { CommissionMemberRow, CommissionPaidRow, CommissionToCheck, CommissionToPay } from '@/types/commission'

defineProps<{
  today: string
  minimum: number
  toPay: CommissionToPay[]
  toCheck: CommissionToCheck[]
  paid: CommissionPaidRow[]
  members: CommissionMemberRow[]
}>()

const { animClass } = usePageAnimation()

const flash = computed(() => usePage().props.flash as { success?: string; error?: string } | undefined)
const message = computed(() => flash.value?.error ?? flash.value?.success)
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Commission" subtitle="Who to pay this month, and who has joined the scheme" eyebrow="Admin" size="compact" />

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <MyCardConstructor v-if="message" padding="small" role="status">
        <div class="text-base font-semibold">
          <MyTextConstructor bodyVariant="inherit" :textColor="flash?.error ? 'text-brand-danger' : 'text-brand-text'" spacing="none">{{ message }}</MyTextConstructor>
        </div>
      </MyCardConstructor>

      <CommissionChecks v-if="toCheck.length" :toCheck="toCheck" />
      <CommissionPayList :toPay="toPay" :today="today" :minimum="minimum" />
      <CommissionPaidList v-if="paid.length" :paid="paid" />
      <CommissionSignUps :members="members" />
    </div>
  </div>
</template>
