<!-- resources/js/components/commission/admin/CommissionPayPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { formatPence } from '@/lib/commission'
import type { CommissionToPay } from '@/types/commission'

// What a payment covers, and the button that records it once the money has
// been sent. The amount shown goes back with the request, so if the sums have
// moved since the page opened the server refuses rather than recording it.
const props = defineProps<{ payee: CommissionToPay | null; today: string; minimum: number }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({ payee: '', total_pence: 0, paid_on: props.today })

watch(() => props.payee, (payee) => {
  if (!payee) return
  form.clearErrors()
  form.payee = payee.key
  form.total_pence = payee.due
  form.paid_on = props.today
})

function save() {
  form.post('/admin/commission-payments', { onSuccess: () => emit('close') })
}
</script>

<template>
  <MyModalConstructor :open="payee !== null" :title="payee ? `Pay ${payee.name} ${formatPence(payee.due)}` : ''" @close="emit('close')">
    <div v-if="payee" class="flex flex-col gap-5 text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        Send the money in your banking app first. Then press the button, and {{ payee.email }} is emailed this list.
      </MyTextConstructor>
      <MyTextConstructor v-if="payee.first_payment" bodyVariant="inherit" spacing="none">
        <strong>This is their first payment,</strong> so ask them for their bank details.
      </MyTextConstructor>
      <MyTextConstructor v-if="payee.due < minimum" bodyVariant="inherit" spacing="none">
        <strong>This is under £{{ minimum / 100 }},</strong> so it normally carries over. Only pay it now if they are leaving the scheme.
      </MyTextConstructor>

      <div class="max-h-60 divide-y divide-brand-border overflow-y-auto rounded-lg border border-brand-border text-sm">
        <div v-for="exam in payee.exams" :key="exam.id" class="flex items-start justify-between gap-4 px-3 py-2">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ exam.candidate }}, {{ exam.exam }}, {{ exam.exam_date }}</MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ formatPence(exam.due) }}</MyTextConstructor>
        </div>
      </div>

      <MyInputConstructor v-model="form.paid_on" type="date" size="compact" labelSize="small" label="Date you paid it" name="paid_on" :error="form.errors.paid_on" />
      <div v-if="(form.errors as Record<string, string>).payment" role="alert">
        <MyTextConstructor bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ (form.errors as Record<string, string>).payment }}</MyTextConstructor>
      </div>
    </div>
    <template #footer>
      <MyButtonConstructor variant="outline" size="small" @click="emit('close')">Not yet</MyButtonConstructor>
      <MyButtonConstructor variant="primary" size="small" :disabled="form.processing" @click="save">I've paid this</MyButtonConstructor>
    </template>
  </MyModalConstructor>
</template>
