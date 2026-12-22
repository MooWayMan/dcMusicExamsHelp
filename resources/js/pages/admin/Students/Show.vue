<!-- resources/js/pages/admin/Students/Show.vue -->
<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, ChevronRight } from 'lucide-vue-next'
import PageHeader from '@/components/reusables/PageHeader.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { useListReturnHref } from '@/composables/useListReturn'

// One student and every exam they have taken, whichever teacher booked it and
// whatever candidate number Trinity gave it. Entries are joined to the student
// by App\Services\EntryStudents (name, with the date of birth as a helper).

interface Entry {
    id: number
    exam_date: string
    subject_area: string
    instrument: string
    grade: string
    result: string
    score: number | null
    teacher_name: string
    teacher_contact_id: number | null
    order_id: number | null
    order_number: string
    candidate_number: string
}

const props = defineProps<{
    student: {
        id: number
        full_name: string
        email: string | null
        teacher: { id: number; name: string } | null
        dates_of_birth: string[]
    }
    entries: Entry[]
    possibleMatches: Array<{ id: number; full_name: string }>
}>()

const { animClass } = usePageAnimation()
const studentsHref = useListReturnHref('/admin/students')

function goBack() { window.history.back() }

const columns = [
    { key: 'exam_date', title: 'Exam date' },
    { key: 'subject_area', title: 'Subject' },
    { key: 'instrument', title: 'Instrument' },
    { key: 'grade', title: 'Grade' },
    { key: 'result', title: 'Result' },
    { key: 'teacher_name', title: 'Teacher' },
    { key: 'order_number', title: 'Order' },
    { key: 'candidate_number', title: 'Candidate #' },
]

const subtitle = `${props.entries.length} exam${props.entries.length === 1 ? '' : 's'}`
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div :class="['mb-4 flex items-center gap-2 text-sm', animClass('fade-up', 0)]">
            <button type="button" title="Back" class="cursor-pointer rounded-lg p-2 text-brand-text-soft hover:bg-brand-surface-soft hover:text-brand-accent" @click="goBack">
                <ArrowLeft class="h-5 w-5" />
            </button>
            <Link :href="studentsHref" class="text-brand-accent hover:underline">
                <MyTextConstructor bodyVariant="inherit" textColor="inherit" spacing="none">Students</MyTextConstructor>
            </Link>
            <ChevronRight class="h-4 w-4 text-brand-text-soft" />
            <div class="text-brand-text-soft">
                <MyTextConstructor bodyVariant="inherit" textColor="inherit" spacing="none">{{ student.full_name }}</MyTextConstructor>
            </div>
        </div>

        <PageHeader :title="student.full_name" :subtitle="subtitle" eyebrow="Student" size="compact" />

        <div :class="['mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2', animClass('fade-up', 1)]">
            <MyCardConstructor title="Details">
                <div class="space-y-2 text-sm">
                    <MyTextConstructor bodyVariant="inherit" spacing="none">
                        Teacher:
                        <Link v-if="student.teacher" :href="`/admin/contacts/${student.teacher.id}`" class="text-brand-accent hover:underline">{{ student.teacher.name }}</Link>
                        <span v-else>none linked</span>
                    </MyTextConstructor>
                    <MyTextConstructor v-if="student.email" bodyVariant="inherit" spacing="none">Email: {{ student.email }}</MyTextConstructor>
                    <MyTextConstructor bodyVariant="inherit" spacing="none">
                        Date of birth: {{ student.dates_of_birth.length ? student.dates_of_birth.join(' / ') : 'not given' }}
                    </MyTextConstructor>
                    <div v-if="student.dates_of_birth.length > 1" class="text-brand-warning">
                        <MyTextConstructor bodyVariant="inherit" textColor="inherit" spacing="none">
                            The bookings give different dates of birth. One of them is probably a typing slip: check with the teacher or parent.
                        </MyTextConstructor>
                    </div>
                </div>
            </MyCardConstructor>

            <MyCardConstructor v-if="possibleMatches.length" title="Possibly the same child">
                <div class="space-y-2 text-sm">
                    <MyTextConstructor bodyVariant="inherit" spacing="none">
                        Same first name and surname, but kept separate because no date of birth matched.
                    </MyTextConstructor>
                    <div class="flex flex-wrap gap-2">
                        <Link v-for="m in possibleMatches" :key="m.id" :href="`/admin/students/${m.id}`" class="text-brand-accent hover:underline">{{ m.full_name }}</Link>
                    </div>
                </div>
            </MyCardConstructor>
        </div>

        <div :class="['mt-6', animClass('fade-up', 2)]">
            <MyCardConstructor title="Exams">
                <MyTableConstructor
                    v-if="entries.length"
                    :data="entries"
                    :columns="columns"
                    row-key="id"
                    size="medium"
                    :striped="true"
                    :bordered="false"
                    :full-width="true"
                    :bare="true"
                >
                    <template #cell-result="{ row }">
                        <span class="text-sm text-brand-text">{{ row.result }}<span v-if="row.score !== null" class="text-brand-text-soft"> ({{ row.score }})</span></span>
                    </template>
                    <template #cell-teacher_name="{ row }">
                        <Link v-if="row.teacher_contact_id" :href="`/admin/contacts/${row.teacher_contact_id}`" class="text-sm text-brand-accent hover:underline" @click.stop>{{ row.teacher_name }}</Link>
                        <span v-else class="text-sm text-brand-text-soft">{{ row.teacher_name }}</span>
                    </template>
                    <template #cell-order_number="{ row }">
                        <Link v-if="row.order_id" :href="`/admin/orders/${row.order_id}`" class="text-sm text-brand-accent hover:underline" @click.stop>{{ row.order_number }}</Link>
                        <span v-else class="text-sm text-brand-text-soft">—</span>
                    </template>
                    <template #cell-candidate_number="{ row }">
                        <span class="select-all text-sm text-brand-text-soft">{{ row.candidate_number }}</span>
                    </template>
                </MyTableConstructor>
                <div v-else class="text-sm text-brand-text-soft">
                    <MyTextConstructor bodyVariant="inherit" textColor="inherit" spacing="none">No exams linked yet.</MyTextConstructor>
                </div>
            </MyCardConstructor>
        </div>
    </div>
</template>
