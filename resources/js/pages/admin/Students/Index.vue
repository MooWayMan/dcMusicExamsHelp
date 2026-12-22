<!-- resources/js/pages/admin/Students/Index.vue -->
<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import { Search, Music, Users, BookOpen, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { useRememberListUrl } from '@/composables/useListReturn'

const { animClass } = usePageAnimation()
useRememberListUrl('/admin/students')

interface InstrumentChip {
    id: number
    name: string
    family: string
}

interface Student {
    id: number
    first_name: string
    last_name: string
    full_name: string
    email: string | null
    teacher_name: string
    teacher_id: number | null
    instruments: InstrumentChip[]
    exam_entries_count: number
}

function uniqueFamilies(instruments: InstrumentChip[]): string[] {
    return [...new Set(instruments.map((i) => i.family).filter(Boolean))]
}

// Short labels used below `lg` so chips don't eat column width on mobile/tablet.
const instrumentShort: Record<string, string> = {
    'Saxophone': 'Sax',
    'Guitar (Acoustic)': 'Gtr (Ac)',
    'Guitar (Classical)': 'Gtr (Cl)',
    'Guitar (Rock/Pop)': 'Gtr (R/P)',
    'Bass Guitar': 'Bass',
    'Ukulele': 'Uke',
    'Violin': 'Vln',
    'Viola': 'Vla',
    'Cello': 'Vc',
    'Double Bass': 'D.Bass',
    'Bassoon': 'Bsn',
    'Clarinet': 'Cl',
    'Flute': 'Fl',
    'Oboe': 'Ob',
    'Recorder': 'Rec',
    'Trumpet': 'Tpt',
    'Trombone': 'Tbn',
    'Cornet': 'Cnt',
    'Tenor Horn': 'T.Horn',
    'Euphonium': 'Euph',
    'Tuba': 'Tba',
    'French Horn': 'F.Horn',
    'Piano': 'Pno',
    'Electronic Keyboard': 'E.Kbd',
    'Organ': 'Org',
    'Harp': 'Hp',
    'Drum Kit': 'Drums',
    'Snare Drum': 'Snare',
    'Tuned Percussion': 'T.Perc',
    'Singing': 'Sing',
    'Singing (Rock/Pop)': 'Sing (R/P)',
    'Singing (Classical)': 'Sing (Cl)',
    'Musical Theatre': 'MT',
}

const familyShort: Record<string, string> = {
    'Strings': 'Str',
    'Brass': 'Brs',
    'Woodwind': 'Wood',
    'Keyboard': 'Keys',
    'Voice': 'Voc',
    'Percussion': 'Perc',
}

function shortInstrument(name: string): string {
    return instrumentShort[name] ?? name
}

function shortFamily(name: string): string {
    return familyShort[name] ?? name
}

interface PaginatedData {
    data: Student[]
    current_page: number
    last_page: number
    total: number
    links: Array<{ url: string | null; label: string; active: boolean }>
}

const props = defineProps<{
    students: PaginatedData
    summary: { total: number; with_exams: number; families: number }
    filters: { search: string | null; family: string | null; sort: string; direction: string }
}>()

const search = ref(props.filters.search ?? '')
let searchTimeout: ReturnType<typeof setTimeout>

function currentFilters(overrides: Record<string, string | undefined> = {}) {
    return {
        search: search.value || undefined,
        family: props.filters.family || undefined,
        sort: props.filters.sort,
        direction: props.filters.direction,
        ...overrides,
    }
}

watch(search, (value) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        router.get('/admin/students', currentFilters({ search: value || undefined }), { preserveState: true, replace: true })
    }, 300)
})

function filterByFamily(family: string | null) {
    router.get('/admin/students', currentFilters({ family: family || undefined }), { preserveState: true, replace: true })
}

function sortBy(column: string) {
    const direction = props.filters.sort === column && props.filters.direction === 'asc' ? 'desc' : 'asc'
    router.get('/admin/students', currentFilters({ sort: column, direction }), { preserveState: true, replace: true })
}

function sortIcon(column: string): string {
    if (props.filters.sort !== column) return ''
    return props.filters.direction === 'asc' ? ' ↑' : ' ↓'
}

const families = ['Keyboard', 'Strings', 'Brass', 'Woodwind', 'Voice', 'Percussion']
</script>

<template>
    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader title="Students" subtitle="All students across your exam network" eyebrow="Admin" size="compact" />

        <!-- Summary pills -->
        <div :class="['mt-6 flex flex-wrap gap-3', animClass('fade-up', 1)]">
            <div class="inline-flex items-center gap-2 rounded-xl border border-brand-border bg-brand-surface px-4 py-2">
                <Users class="h-4 w-4 text-brand-text-soft" />
                <span class="text-sm font-medium text-brand-text-soft">Total</span>
                <span class="text-xl font-bold text-brand-text">{{ summary.total }}</span>
            </div>
            <div class="inline-flex items-center gap-2 rounded-xl border border-brand-border bg-brand-surface px-4 py-2">
                <BookOpen class="h-4 w-4 text-brand-accent" />
                <span class="text-sm font-medium text-brand-text-soft">With Exams</span>
                <span class="text-xl font-bold text-brand-accent">{{ summary.with_exams }}</span>
            </div>
            <div class="inline-flex items-center gap-2 rounded-xl border border-brand-border bg-brand-surface px-4 py-2">
                <Music class="h-4 w-4 text-brand-text-soft" />
                <span class="text-sm font-medium text-brand-text-soft">Families</span>
                <span class="text-xl font-bold text-brand-text">{{ summary.families }}</span>
            </div>
        </div>

        <!-- Search -->
        <div :class="['mt-4', animClass('fade-up', 2)]">
            <div class="relative">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-brand-text-soft" />
                <input v-model="search" type="text" placeholder="Search by name, teacher, or instrument..."
                    class="w-full rounded-lg border border-brand-border bg-brand-surface py-3 pl-10 pr-4 text-lg text-brand-text placeholder:text-brand-text-soft focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent" />
            </div>
        </div>

        <!-- Instrument family filter pills -->
        <div :class="['mt-3 flex flex-wrap gap-1', animClass('fade-up', 2)]">
            <button @click="filterByFamily(null)"
                class="cursor-pointer rounded-full px-3 py-1.5 text-sm font-medium transition-colors"
                :class="!filters.family ? 'bg-brand-accent text-brand-text-inverse' : 'bg-brand-surface-soft text-brand-text-soft hover:text-brand-text'">
                All Families
            </button>
            <button v-for="fam in families" :key="fam"
                @click="filterByFamily(fam)"
                class="cursor-pointer rounded-full px-3 py-1.5 text-sm font-medium transition-colors"
                :class="filters.family === fam ? 'bg-brand-accent text-brand-text-inverse' : 'bg-brand-surface-soft text-brand-text-soft hover:text-brand-text'">
                {{ fam }}
            </button>
        </div>

        <!-- Table -->
        <div :class="['mt-4 rounded-xl border border-brand-border bg-brand-surface', animClass('fade-up', 3)]">
            <!-- Top Pagination -->
            <div v-if="students.last_page > 1" class="flex items-center justify-between border-b border-brand-border px-4 py-3">
                <p class="text-base text-brand-text-soft">Page {{ students.current_page }} of {{ students.last_page }} &middot; {{ students.total }} students</p>
                <div class="flex items-center gap-2 sm:hidden">
                    <Link v-if="students.current_page > 1" :href="students.links[0].url!" class="rounded p-2 text-brand-text-soft hover:bg-brand-surface-soft" preserve-state>
                        <ChevronLeft class="h-5 w-5" />
                    </Link>
                    <span v-else class="rounded p-2 text-brand-border"><ChevronLeft class="h-5 w-5" /></span>
                    <Link v-if="students.current_page < students.last_page" :href="students.links[students.links.length - 1].url!" class="rounded p-2 text-brand-text-soft hover:bg-brand-surface-soft" preserve-state>
                        <ChevronRight class="h-5 w-5" />
                    </Link>
                    <span v-else class="rounded p-2 text-brand-border"><ChevronRight class="h-5 w-5" /></span>
                </div>
                <div class="hidden gap-1 sm:flex">
                    <template v-for="link in students.links" :key="'top-' + link.label">
                        <Link v-if="link.url" :href="link.url"
                            class="rounded px-3 py-1 text-base transition-colors"
                            :class="link.active ? 'bg-brand-accent text-brand-text-inverse font-semibold' : 'text-brand-text-soft hover:bg-brand-surface-soft'"
                            v-html="link.label" preserve-state />
                        <span v-else class="rounded px-3 py-1 text-base text-brand-border" v-html="link.label" />
                    </template>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[600px] w-full text-left text-base">
                    <thead class="border-b border-brand-border bg-brand-surface-soft">
                        <tr>
                            <th class="cursor-pointer px-4 py-3 font-semibold text-brand-text hover:text-brand-accent" @click="sortBy('last_name')">
                                Name{{ sortIcon('last_name') }}
                            </th>
                            <th class="cursor-pointer px-4 py-3 font-semibold text-brand-text hover:text-brand-accent" @click="sortBy('teacher')">
                                Teacher{{ sortIcon('teacher') }}
                            </th>
                            <th class="cursor-pointer px-4 py-3 font-semibold text-brand-text hover:text-brand-accent" @click="sortBy('instrument')">
                                Instrument{{ sortIcon('instrument') }}
                            </th>
                            <th class="cursor-pointer px-4 py-3 font-semibold text-brand-text hover:text-brand-accent" @click="sortBy('instrument_family')">
                                Family{{ sortIcon('instrument_family') }}
                            </th>
                            <th class="cursor-pointer px-4 py-3 text-center font-semibold text-brand-text hover:text-brand-accent" @click="sortBy('exam_entries_count')">
                                Exams{{ sortIcon('exam_entries_count') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        <tr v-for="student in students.data" :key="student.id" class="transition-colors hover:bg-brand-surface-soft">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/students/${student.id}`" class="block font-medium text-brand-accent hover:underline">{{ student.full_name }}</Link>
                                <p v-if="student.email" class="text-sm text-brand-text-soft">{{ student.email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <Link v-if="student.teacher_name !== '—'"
                                    :href="`/admin/exam-entries?search=${encodeURIComponent(student.teacher_name)}`"
                                    class="text-brand-accent hover:underline">
                                    <span class="text-brand-accent">{{ student.teacher_name }}</span>
                                </Link>
                                <span v-else class="text-sm text-brand-text-soft">—</span>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="student.instruments.length" class="flex flex-wrap items-center gap-1.5">
                                    <Music class="h-4 w-4 shrink-0 text-brand-text-soft" />
                                    <span v-for="inst in student.instruments" :key="inst.id"
                                        class="rounded-full bg-brand-surface-soft px-2 py-0.5 text-sm font-medium text-brand-text"
                                        :title="inst.name">
                                        <span class="lg:hidden">{{ shortInstrument(inst.name) }}</span>
                                        <span class="hidden lg:inline">{{ inst.name }}</span>
                                    </span>
                                </div>
                                <span v-else class="text-brand-text-soft">—</span>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="uniqueFamilies(student.instruments).length" class="flex flex-wrap gap-1">
                                    <span v-for="fam in uniqueFamilies(student.instruments)" :key="fam"
                                        class="rounded-full bg-brand-surface-soft px-2.5 py-1 text-sm font-medium text-brand-text-soft"
                                        :title="fam">
                                        <span class="lg:hidden">{{ shortFamily(fam) }}</span>
                                        <span class="hidden lg:inline">{{ fam }}</span>
                                    </span>
                                </div>
                                <span v-else class="text-brand-text-soft">—</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <Link :href="`/admin/exam-entries?student_id=${student.id}&from=students`"
                                    class="font-medium text-brand-accent hover:underline">
                                    {{ student.exam_entries_count }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!students.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-base text-brand-text-soft">
                                No students found{{ search ? ' matching your search' : '' }}.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Bottom Pagination -->
            <div v-if="students.last_page > 1" class="flex items-center justify-between border-t border-brand-border px-4 py-3">
                <p class="text-base text-brand-text-soft">Page {{ students.current_page }} of {{ students.last_page }}</p>
                <div class="flex items-center gap-2 sm:hidden">
                    <Link v-if="students.current_page > 1" :href="students.links[0].url!" class="rounded p-2 text-brand-text-soft hover:bg-brand-surface-soft" preserve-state>
                        <ChevronLeft class="h-5 w-5" />
                    </Link>
                    <span v-else class="rounded p-2 text-brand-border"><ChevronLeft class="h-5 w-5" /></span>
                    <Link v-if="students.current_page < students.last_page" :href="students.links[students.links.length - 1].url!" class="rounded p-2 text-brand-text-soft hover:bg-brand-surface-soft" preserve-state>
                        <ChevronRight class="h-5 w-5" />
                    </Link>
                    <span v-else class="rounded p-2 text-brand-border"><ChevronRight class="h-5 w-5" /></span>
                </div>
                <div class="hidden gap-1 sm:flex">
                    <template v-for="link in students.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url"
                            class="rounded px-3 py-1 text-base transition-colors"
                            :class="link.active ? 'bg-brand-accent text-brand-text-inverse font-semibold' : 'text-brand-text-soft hover:bg-brand-surface-soft'"
                            v-html="link.label" preserve-state />
                        <span v-else class="rounded px-3 py-1 text-base text-brand-border" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
