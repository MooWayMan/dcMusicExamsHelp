<!-- resources/js/components/orders/MyTrinityBookersPanel.vue -->
<script setup lang="ts">
// Fill each candidate's booker (email, and the teacher where MyTrinity marks
// the booking "(Teacher)") from a paste of the MyTrinity session page. The
// rules live in App\Services\MyTrinityBookers; this only shows the preview
// and sends the same paste to apply it.
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Eye, Check } from 'lucide-vue-next'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import { xsrfToken } from '@/lib/utils'

interface PlanRow {
    enrolment_reference: string
    entry_id: number | null
    candidate_name: string | null
    booked_by: string | null
    is_teacher: boolean
    email: string | null
    fill: Record<string, string>
    teacher: { id: number | null; name: string; email: string; new: boolean } | null
    changes: boolean
}

interface Plan {
    rows: PlanRow[]
    changes: number
    unmatched: number
    without_reference: number
    bookings_found: number
}

const props = defineProps<{ orderId: number }>()

const text = ref('')
const plan = ref<Plan | null>(null)
const error = ref<string | null>(null)
const done = ref<string | null>(null)
const busy = ref(false)

const columns = [
    { key: 'candidate_name', title: 'Candidate' },
    { key: 'booked_by', title: 'Booked by' },
    { key: 'email', title: 'Email' },
    { key: 'will', title: 'Will fill in' },
]

const rows = computed(() => (plan.value?.rows ?? []).map((r) => ({ ...r, will: willText(r) })))

function willText(r: PlanRow): string {
    if (!r.entry_id) return 'Not on this order'
    const parts: string[] = []
    if (r.fill.applicant_email) parts.push('email')
    if (r.teacher) parts.push(`teacher ${r.teacher.name}${r.teacher.new ? ' (new contact)' : ''}`)
    return parts.length ? parts.join(', ') : 'Nothing: already set'
}

async function send(action: 'preview' | 'apply') {
    busy.value = true
    error.value = null
    done.value = null
    try {
        const res = await fetch(`/admin/orders/${props.orderId}/mytrinity-bookers/${action}`, {
            method: 'POST',
            body: JSON.stringify({ text: text.value }),
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrfToken() },
        })
        const data = await res.json().catch(() => ({}))
        if (!res.ok) throw new Error(data.error || data.message || `Request failed (${res.status}).`)
        if (action === 'preview') {
            plan.value = data
        } else {
            done.value = `Updated ${data.entries_updated} candidate${data.entries_updated === 1 ? '' : 's'}; ${data.teachers_linked} linked to a teacher; ${data.contacts_created} new teacher contact${data.contacts_created === 1 ? '' : 's'}.`
            plan.value = null
            text.value = ''
            router.reload({ only: ['order'] })
        }
    } catch (e: unknown) {
        error.value = e instanceof Error ? e.message : 'Something went wrong.'
    } finally {
        busy.value = false
    }
}
</script>

<template>
    <MyCardConstructor title="Fill bookers from MyTrinity">
        <div class="space-y-4">
            <div class="text-sm">
                <MyTextConstructor bodyVariant="inherit" spacing="none">
                    <template #myPara>
                        On the MyTrinity session page, select and copy the Bookings tab's table, then the Enrolments tab's table (every page), and paste both here. Candidates are matched on their Enrolment ID. Only empty fields are filled: the booker's email, and the teacher where MyTrinity says "(Teacher)".
                    </template>
                </MyTextConstructor>
            </div>

            <MyTextareaConstructor v-model="text" :rows="6" size="compact" placeholder="Paste the Bookings and Enrolments tables here" />

            <div class="flex flex-wrap items-center gap-2">
                <MyButtonConstructor size="small" variant="outline" :icon="Eye" :disabled="busy || !text.trim()" @click="send('preview')">Preview</MyButtonConstructor>
                <MyButtonConstructor v-if="plan && plan.changes" size="small" variant="primary" :icon="Check" :disabled="busy" @click="send('apply')">
                    Apply to {{ plan.changes }} candidate{{ plan.changes === 1 ? '' : 's' }}
                </MyButtonConstructor>
            </div>

            <div v-if="error" class="text-sm text-brand-danger">
                <MyTextConstructor bodyVariant="inherit" spacing="none"><template #myPara>{{ error }}</template></MyTextConstructor>
            </div>
            <div v-if="done" class="text-sm text-brand-teal">
                <MyTextConstructor bodyVariant="inherit" spacing="none"><template #myPara>{{ done }}</template></MyTextConstructor>
            </div>

            <template v-if="plan">
                <div class="text-sm text-brand-text-soft">
                    <MyTextConstructor bodyVariant="inherit" spacing="none">
                        <template #myPara>
                            {{ plan.rows.length }} enrolments read, {{ plan.bookings_found }} bookings read, {{ plan.changes }} to fill in.
                            <span v-if="plan.unmatched"> {{ plan.unmatched }} not on this order.</span>
                            <span v-if="plan.without_reference"> {{ plan.without_reference }} candidates on this order have no Enrolment ID yet: import this order's Trinity Online enrolment list (Import, box 2) and preview again.</span>
                            <span v-if="!plan.bookings_found"> No Bookings tab found, so no teachers can be linked.</span>
                        </template>
                    </MyTextConstructor>
                </div>
                <MyTableConstructor :data="rows" :columns="columns" row-key="enrolment_reference" size="medium" :striped="true" :bordered="false" :full-width="true" :bare="true">
                    <template #cell-candidate_name="{ row }">
                        <span class="text-sm text-brand-text">{{ row.candidate_name ?? row.enrolment_reference }}</span>
                    </template>
                    <template #cell-booked_by="{ row }">
                        <span class="text-sm text-brand-text-soft">{{ row.booked_by ?? '—' }}{{ row.is_teacher ? ' (Teacher)' : '' }}</span>
                    </template>
                    <template #cell-email="{ value }">
                        <span class="text-sm text-brand-text-soft">{{ value ?? '—' }}</span>
                    </template>
                    <template #cell-will="{ row }">
                        <span class="text-sm" :class="row.changes ? 'text-brand-teal' : 'text-brand-text-soft'">{{ row.will }}</span>
                    </template>
                </MyTableConstructor>
            </template>
        </div>
    </MyCardConstructor>
</template>
