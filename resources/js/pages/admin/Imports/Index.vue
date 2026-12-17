<!-- resources/js/pages/admin/Imports/Index.vue -->
<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { xsrfToken } from '@/lib/utils'
import { Upload, FileText, CheckCircle2, AlertCircle, Loader2, Database, X, UploadCloud, FolderOpen } from 'lucide-vue-next'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'

interface RecentRun {
    id: number
    type: string
    filename: string | null
    summary: Record<string, unknown> | null
    created_at: string | null
    user_name: string | null
}

const props = defineProps<{
    defaults: { year: number; quarter: number }
    recent: RecentRun[]
    schools: Array<{ id: number; name: string }>
    candidateCsvHeaders: { enrolment: string[]; summary: string[]; marksheet: string[] }
}>()

// ──────────────────────────────────────────────────────────────────
// Box 0 — A whole folder of Trinity downloads at once
// ──────────────────────────────────────────────────────────────────
// The weekly download task leaves one folder per order (its Enrolment.csv)
// with one sub-folder per candidate who has a result (Enrolment, Summary,
// Marksheet). Drop the quarter's folder once: every order's candidates are
// added, then every result. Sent as JSON (path + base64) because a quarter is
// ~100 files and PHP accepts at most 20 uploads per request.

interface FolderFile { path: string; contents: string }
interface FolderOrderRow {
    key: string; folder: string; order_number: string
    found?: boolean; to_create?: number; to_update?: number; warnings?: string[]; error: string | null
}
interface FolderCandidateRow {
    key: string; folder: string; error: string | null
    candidate_name?: string; candidate_number?: string; order_number?: string | null
    instrument?: string | null; grade?: string | null; score?: number; result?: string
    applicant_name?: string; submitter_name?: string; needs_email?: boolean; warnings?: string[]
    role?: string | null; role_reason?: string; teacher_contact_id?: number | null; teacher_name?: string | null
}
interface FolderDecision { role: string | null; applicant_email: string; teacher_contact_id: number | null; teacher_name: string }

const folderFiles = ref<FolderFile[]>([])
const folderName = ref('')
const folderPreview = ref<{ orders: FolderOrderRow[]; candidates: FolderCandidateRow[]; ignored: string[] } | null>(null)
const folderDecisions = ref<Record<string, FolderDecision>>({})
const folderError = ref<string | null>(null)
const folderBusy = ref(false)
const folderDone = ref<{ orders: number; candidates: number; skipped: Array<{ key: string; reason: string }> } | null>(null)
const folderDragOver = ref(false)
const folderInputRef = ref<HTMLInputElement | null>(null)
const roleOptions = [
    { value: 'teacher', label: 'Teacher' },
    { value: 'school_admin', label: 'School admin' },
    { value: 'parent', label: 'Parent' },
    { value: 'self', label: 'Self' },
]

function toBase64(buf: ArrayBuffer): string {
    const bytes = new Uint8Array(buf)
    let bin = ''
    for (let i = 0; i < bytes.length; i += 0x8000) {
        bin += String.fromCharCode(...bytes.subarray(i, i + 0x8000))
    }
    return btoa(bin)
}

async function readFolderFiles(list: Array<{ file: File; path: string }>) {
    const csvs = list.filter(f => /\.(csv|tsv|txt)$/i.test(f.file.name))
    folderFiles.value = await Promise.all(csvs.map(async f => ({ path: f.path, contents: toBase64(await f.file.arrayBuffer()) })))
    folderName.value = csvs[0]?.path.split('/')[0] ?? ''
    folderPreview.value = null
    folderDone.value = null
    folderError.value = csvs.length ? null : 'No CSV files found in that folder.'
    if (csvs.length) await previewFolder()
}

function onFolderSelected(e: Event) {
    const input = e.target as HTMLInputElement
    const files = Array.from(input.files ?? []).map(file => ({ file, path: (file as File & { webkitRelativePath: string }).webkitRelativePath || file.name }))
    input.value = ''
    readFolderFiles(files)
}

// Dropped folders arrive as entries; walk them to collect every file with its path.
async function walkEntry(entry: FileSystemEntry, prefix: string, out: Array<{ file: File; path: string }>) {
    if (entry.isFile) {
        const file = await new Promise<File>((resolve, reject) => (entry as FileSystemFileEntry).file(resolve, reject))
        out.push({ file, path: prefix + entry.name })
    } else if (entry.isDirectory) {
        const reader = (entry as FileSystemDirectoryEntry).createReader()
        let batch: FileSystemEntry[]
        do {
            batch = await new Promise<FileSystemEntry[]>((resolve, reject) => reader.readEntries(resolve, reject))
            for (const child of batch) await walkEntry(child, prefix + entry.name + '/', out)
        } while (batch.length)
    }
}

async function onFolderDrop(e: DragEvent) {
    e.preventDefault()
    folderDragOver.value = false
    const items = Array.from(e.dataTransfer?.items ?? [])
    const out: Array<{ file: File; path: string }> = []
    for (const item of items) {
        const entry = item.webkitGetAsEntry?.()
        if (entry) await walkEntry(entry, '', out)
    }
    readFolderFiles(out)
}

function xsrfHeader(): Record<string, string> {
    const token = xsrfToken()
    return token ? { 'X-XSRF-TOKEN': token } : {}
}

async function postFolder(url: string, body: Record<string, unknown>) {
    const res = await fetch(url, {
        method: 'POST',
        body: JSON.stringify(body),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...xsrfHeader() },
    })
    const data = await res.json().catch(() => ({}))
    if (!res.ok) throw new Error(data.error || data.message || `Request failed (${res.status}).`)
    return data
}

async function previewFolder() {
    folderBusy.value = true
    folderError.value = null
    try {
        const data = await postFolder('/admin/imports/preview-folder', { files: folderFiles.value })
        folderPreview.value = data
        const decisions: Record<string, FolderDecision> = {}
        for (const c of data.candidates as FolderCandidateRow[]) {
            if (c.error) continue
            decisions[c.key] = {
                role: c.role ?? null,
                applicant_email: '',
                teacher_contact_id: c.teacher_contact_id ?? null,
                teacher_name: c.teacher_name ?? '',
            }
        }
        folderDecisions.value = decisions
    } catch (err: unknown) {
        folderError.value = err instanceof Error ? err.message : 'Preview failed.'
    } finally {
        folderBusy.value = false
    }
}

const folderReadyCandidates = computed(() => (folderPreview.value?.candidates ?? []).filter(c => !c.error))
const folderBlocked = computed(() => folderReadyCandidates.value.filter(c => {
    const d = folderDecisions.value[c.key]
    return !d?.role || (c.needs_email && !d.applicant_email.trim())
}))

function folderTeacherish(key: string): boolean {
    const role = folderDecisions.value[key]?.role
    return role === 'teacher' || role === 'school_admin'
}

function onFolderTeacherNameInput(key: string) {
    // A typed name no longer points at the matched contact.
    folderDecisions.value[key].teacher_contact_id = null
}

async function commitFolder() {
    if (folderBlocked.value.length) return
    folderBusy.value = true
    folderError.value = null
    try {
        const decisions: Record<string, Record<string, unknown>> = {}
        for (const [key, d] of Object.entries(folderDecisions.value)) {
            decisions[key] = {
                role: d.role,
                applicant_email: d.applicant_email.trim() || null,
                teacher_contact_id: d.teacher_contact_id,
                teacher_name: d.teacher_name.trim() || null,
            }
        }
        folderDone.value = await postFolder('/admin/imports/commit-folder', { files: folderFiles.value, decisions })
        folderPreview.value = null
        router.reload({ only: ['recent'] })
    } catch (err: unknown) {
        folderError.value = err instanceof Error ? err.message : 'Import failed.'
    } finally {
        folderBusy.value = false
    }
}

function folderLabel(path: string): string {
    return path.split('/').slice(1).join(' / ') || path
}

// ──────────────────────────────────────────────────────────────────
// Box 1 — Orders (Trinity order list)
// ──────────────────────────────────────────────────────────────────

const ordersFile = ref<File | null>(null)
const ordersYear = ref<number>(props.defaults.year)
const ordersQuarter = ref<number>(props.defaults.quarter)
const ordersPreview = ref<{
    totals: { rows_in_csv: number; in_quarter: number; filtered_out: number; to_create: number; to_update: number }
    toCreate: Array<Record<string, string | number | null>>
    toUpdate: Array<Record<string, string | number | null>>
} | null>(null)
const ordersError = ref<string | null>(null)
const ordersBusy = ref(false)

const yearOptions = [2025, 2026, 2027, 2028]
const quarterOptions = [1, 2, 3, 4]

const ordersDragOver = ref(false)
const ordersInputRef = ref<HTMLInputElement | null>(null)

function setOrdersFile(file: File | null) {
    ordersFile.value = file
    ordersPreview.value = null
    ordersError.value = null
}

function onOrdersFileSelected(e: Event) {
    const target = e.target as HTMLInputElement
    setOrdersFile(target.files && target.files[0] ? target.files[0] : null)
    // Reset the native input so re-selecting the same file fires change again.
    if (target) target.value = ''
}

function onOrdersDrop(e: DragEvent) {
    e.preventDefault()
    ordersDragOver.value = false
    const f = e.dataTransfer?.files?.[0]
    if (!f) return
    if (!/\.csv$/i.test(f.name)) {
        ordersError.value = 'Please drop a .csv file.'
        return
    }
    setOrdersFile(f)
}

function onOrdersDragOver(e: DragEvent) {
    e.preventDefault()
    ordersDragOver.value = true
}
function onOrdersDragLeave() {
    ordersDragOver.value = false
}
function openOrdersPicker() {
    ordersInputRef.value?.click()
}
function onOrdersDropZoneKey(e: KeyboardEvent) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault()
        openOrdersPicker()
    }
}
function clearOrdersFile() {
    setOrdersFile(null)
}

async function submitOrdersPreview() {
    if (!ordersFile.value) {
        ordersError.value = 'Please choose a CSV file first.'
        return
    }
    ordersBusy.value = true
    ordersError.value = null
    ordersPreview.value = null

    const fd = new FormData()
    fd.append('file', ordersFile.value)
    fd.append('year', String(ordersYear.value))
    fd.append('quarter', String(ordersQuarter.value))

    try {
        const res = await fetch('/admin/imports/preview-orders', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        })
        if (!res.ok) {
            const data = await res.json().catch(() => ({}))
            ordersError.value = data.error || data.message || `Preview failed (${res.status}).`
        } else {
            ordersPreview.value = await res.json()
        }
    } catch (err: unknown) {
        ordersError.value = err instanceof Error ? err.message : 'Preview failed.'
    } finally {
        ordersBusy.value = false
    }
}

function commitOrders() {
    if (!ordersFile.value) return
    const form = useForm({
        file: ordersFile.value,
        year: ordersYear.value,
        quarter: ordersQuarter.value,
    })
    form.post('/admin/imports/commit-orders', {
        forceFormData: true,
        onSuccess: () => {
            ordersFile.value = null
            ordersPreview.value = null
        },
    })
}

// ──────────────────────────────────────────────────────────────────
// Box 2 — Candidates before results (Generate Summary of Entries)
// ──────────────────────────────────────────────────────────────────

const enrolFile = ref<File | null>(null)
const enrolOrderNumber = ref<string>('')
const enrolPreview = ref<{
    order: { id: number; trinity_order_number: string; candidates: number } | null
    submitters: string[]
    totals: { rows: number; to_create: number; to_update: number; total_fees: number; commission_estimate: number }
    toCreate: Array<Record<string, unknown>>
    toUpdate: Array<Record<string, unknown>>
    warnings: string[]
} | null>(null)
const enrolError = ref<string | null>(null)

// Instrument label for an enrolment-list preview row. Kept in the script (not
// an inline `as { name?: string }` cast in the template) because vue-tsc can't
// parse an object type literal inside a {{ }} interpolation.
function enrolInstrumentName(c: Record<string, unknown>): string {
    const inst = c.instrument as { name?: string } | null
    return inst?.name || String(c.instrument_raw ?? '')
}
const enrolBusy = ref(false)
const enrolDragOver = ref(false)
const enrolInputRef = ref<HTMLInputElement | null>(null)

function setEnrolFile(file: File | null) {
    enrolFile.value = file
    enrolPreview.value = null
    enrolError.value = null
}
function onEnrolFileSelected(e: Event) {
    const t = e.target as HTMLInputElement
    setEnrolFile(t.files && t.files[0] ? t.files[0] : null)
    if (t) t.value = ''
}
function onEnrolDrop(e: DragEvent) {
    e.preventDefault()
    enrolDragOver.value = false
    const f = e.dataTransfer?.files?.[0]
    if (!f) return
    if (!/\.(csv|txt|tsv)$/i.test(f.name)) {
        enrolError.value = 'Please drop a .csv file.'
        return
    }
    setEnrolFile(f)
}
function onEnrolDragOver(e: DragEvent) { e.preventDefault(); enrolDragOver.value = true }
function onEnrolDragLeave() { enrolDragOver.value = false }
function openEnrolPicker() { enrolInputRef.value?.click() }
function onEnrolDropZoneKey(e: KeyboardEvent) {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openEnrolPicker() }
}
function clearEnrolFile() { setEnrolFile(null) }

async function submitEnrolPreview() {
    if (!enrolFile.value) { enrolError.value = 'Please choose the enrolment CSV first.'; return }
    if (!enrolOrderNumber.value.trim()) { enrolError.value = 'Please paste the order number.'; return }
    enrolBusy.value = true
    enrolError.value = null
    enrolPreview.value = null

    const fd = new FormData()
    fd.append('file', enrolFile.value)
    fd.append('order_number', enrolOrderNumber.value.trim())

    try {
        const res = await fetch('/admin/imports/preview-enrolment-list', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        })
        if (!res.ok) {
            const data = await res.json().catch(() => ({}))
            enrolError.value = data.error || data.message || `Preview failed (${res.status}).`
        } else {
            enrolPreview.value = await res.json()
        }
    } catch (err: unknown) {
        enrolError.value = err instanceof Error ? err.message : 'Preview failed.'
    } finally {
        enrolBusy.value = false
    }
}

function commitEnrolList() {
    if (!enrolFile.value || !enrolOrderNumber.value.trim()) return
    const form = useForm({ file: enrolFile.value, order_number: enrolOrderNumber.value.trim() })
    form.post('/admin/imports/commit-enrolment-list', {
        forceFormData: true,
        onSuccess: () => {
            enrolFile.value = null
            enrolOrderNumber.value = ''
            enrolPreview.value = null
        },
    })
}

// ──────────────────────────────────────────────────────────────────
// Box 3 — Results, one candidate at a time (Enrolment + Summary + Marksheet)
// ──────────────────────────────────────────────────────────────────

const enrolmentFile = ref<File | null>(null)
const summaryFile = ref<File | null>(null)
const marksheetFile = ref<File | null>(null)

// "Reuse previous order file": keep the whole-order Enrolment CSV from the last
// commit so the next candidate only needs the two new files (Summary +
// Marksheet). The server matches the right candidate by candidate number.
const reuseOrderFile = ref(false)
const previousEnrolmentFile = ref<File | null>(null)
// Submitter/teacher/applicant are constant across an order, so carry the
// confirmed role + teacher + school + applicant email forward while reusing.
const previousRole = ref<string | null>(null)
const previousTeacherContactId = ref<number | null>(null)
const previousTeacherName = ref<string>('')
const previousTeacherEmail = ref<string>('')
const previousSchoolName = ref<string>('')
const previousSchoolId = ref<number | null>(null)
const previousApplicantEmail = ref<string>('')
const dob = ref<string>('')
const applicantEmail = ref<string>('')
// Tracks whether the user has manually typed in the email field, so we
// don't overwrite their value when they swap CSVs.
const applicantEmailUserEdited = ref(false)
// Auto-derived from Submitter Email in the Enrolment CSV when names match.
const autoApplicantEmail = ref<string>('')

// Used to decide whether to show the Applicant Email field. Compare
// Submitter and Applicant names from the Enrolment CSV header preview.
const submitterName = ref<string>('')
const applicantName = ref<string>('')

// Drop-zone state for the per-candidate triple
const candidateDragOver = ref(false)
const candidateInputRef = ref<HTMLInputElement | null>(null)
const candidateClassifyNote = ref<string>('')
const candidateExtrasWarning = ref<string>('')

const candidatePreview = ref<{
    warnings: string[]
    candidate: Record<string, string | null>
    order: Record<string, string | number | null> | null
    derivedRole: string
    roleSuggestion: {
        role: string | null
        reason: string
        matched_contact: { id: number; name: string; types: string[]; matched_by: string; who: string } | null
    }
    derivedEmail: string | null
    fee: number
    instrument: { id: number; name: string } | null
    grade: string | null
    delivery_method: string
    score: number
    result: string | null
    exam_date: string | null
    teacher_name: string | null
    school_name: string | null
    subject_area: string | null
    digital_certificate_id: string | null
} | null>(null)
const candidateError = ref<string | null>(null)
const candidateBusy = ref(false)

// Human-confirmed booking role for the current preview. Trinity gives no
// teacher field, so the role is confirmed every time before commit rather
// than guessed. Pre-filled from the preview's suggestion.
const chosenRole = ref<string | null>(null)
const teacherName = ref<string>('')
const teacherEmail = ref<string>('')
const teacherContactId = ref<number | null>(null)
// School-admin role: which school the entry rolls up to.
const schoolName = ref<string>('')
const schoolId = ref<number | null>(null)

const roleIsTeacherish = computed(
    () => chosenRole.value === 'teacher' || chosenRole.value === 'school_admin',
)
const roleIsSchoolAdmin = computed(() => chosenRole.value === 'school_admin')

// Keep schoolId in sync with the typed name: an exact match to an existing
// school sends its id (precise reuse); anything else is treated as a new
// school name to find-or-create.
function onSchoolInput() {
    const match = props.schools.find(
        (s) => s.name.trim().toLowerCase() === schoolName.value.trim().toLowerCase(),
    )
    schoolId.value = match ? match.id : null
}

const canCommit = computed(() => {
    if (!chosenRole.value) return false
    if (roleIsTeacherish.value && !teacherName.value.trim()) return false
    if (roleIsSchoolAdmin.value && !schoolName.value.trim()) return false
    return true
})

const namesDiffer = computed(() =>
    submitterName.value && applicantName.value &&
    submitterName.value.trim().toLowerCase() !== applicantName.value.trim().toLowerCase()
)

const namesMatch = computed(() =>
    submitterName.value && applicantName.value &&
    submitterName.value.trim().toLowerCase() === applicantName.value.trim().toLowerCase()
)

// Decode a CSV file's bytes into text, handling UTF-16 LE/BE BOMs that
// Trinity exports sometimes use.
async function decodeCsv(file: File): Promise<string> {
    const buf = await file.arrayBuffer()
    const bytes = new Uint8Array(buf)
    if (bytes.length >= 2 && bytes[0] === 0xff && bytes[1] === 0xfe) {
        return new TextDecoder('utf-16le').decode(bytes.slice(2))
    }
    if (bytes.length >= 2 && bytes[0] === 0xfe && bytes[1] === 0xff) {
        return new TextDecoder('utf-16be').decode(bytes.slice(2))
    }
    return new TextDecoder('utf-8').decode(bytes)
}

// Read just the first non-empty line of a CSV, BOM-aware. Cheaper than
// decoding the whole file when we only need the header for classification.
async function readFirstLine(file: File): Promise<string> {
    const text = await decodeCsv(file)
    const firstLine = text.split(/\r\n|\n/).find(l => l.trim() !== '') ?? ''
    return firstLine.trim()
}

type CandidateSlot = 'enrolment' | 'summary' | 'marksheet' | null

// A file goes in a slot when its header has every column the importer
// requires for that slot (props.candidateCsvHeaders, from
// TrinityCsvImporter::candidateCsvHeaders), in any order. Matching on the
// first few columns only knew the digital enrolment export, so the
// face-to-face one ("Line #, Unique Electronic Reference, …") was turned
// away even though the import reads it fine.
function classifyHeader(header: string): CandidateSlot {
    // Trinity exports default to Tab Delimited Text File but allow Comma
    // Separated, and wrap each column in double-quotes.
    const delimiter = header.includes('\t') ? '\t' : ','
    const columns = new Set(
        header
            .replace(/^\uFEFF/, '')
            .split(delimiter)
            .map(c => c.trim().replace(/^"(.*)"$/s, '$1').trim()),
    )
    const has = (required: string[]) => required.every(h => columns.has(h))
    // Most specific first: a Summary also carries Examination and
    // Candidate Number, so it must be tested before Enrolment.
    if (has(props.candidateCsvHeaders.marksheet)) return 'marksheet'
    if (has(props.candidateCsvHeaders.summary)) return 'summary'
    if (has(props.candidateCsvHeaders.enrolment)) return 'enrolment'
    return null
}

// Quick best-effort parse of the Enrolment CSV in-browser so we know
// whether to show the Applicant Email field. Real parsing happens
// server-side; this is just a UX hint.
async function tryReadEnrolmentNames(file: File) {
    submitterName.value = ''
    applicantName.value = ''
    autoApplicantEmail.value = ''
    try {
        const text = await decodeCsv(file)
        const lines = text.split(/\r\n|\n/).filter(l => l.trim() !== '')
        if (lines.length < 2) return
        // Auto-detect delimiter — Trinity exports default to tab-delimited.
        const delimiter = lines[0].includes('\t') ? '\t' : ','
        // Strip outer double-quotes that real Trinity exports wrap text fields with.
        const stripQuotes = (s: string) => s.trim().replace(/^"(.*)"$/s, '$1').trim()
        const headers = lines[0].split(delimiter).map(h => stripQuotes(h).replace(/^﻿/, ''))
        // Skip the first data row only if its candidate number is empty (Centre Commission row).
        for (let i = 1; i < lines.length; i++) {
            const cols = lines[i].split(delimiter)
            if (cols.length < headers.length) continue
            const map: Record<string, string> = {}
            headers.forEach((h, idx) => { map[h] = stripQuotes(cols[idx] ?? '') })
            if (!map['Candidate Number']) continue
            submitterName.value = `${map['Submitter First Name'] ?? ''} ${map['Submitter Last Name'] ?? ''}`.trim()
            applicantName.value = `${map['Applicant First Name'] ?? ''} ${map['Applicant Last Name'] ?? ''}`.trim()
            autoApplicantEmail.value = (map['Submitter Email Address'] ?? '').trim()
            break
        }
    } catch {
        // best-effort only
    }

    // Only auto-fill when names match AND user hasn't typed their own value.
    if (namesMatch.value && autoApplicantEmail.value && !applicantEmailUserEdited.value) {
        applicantEmail.value = autoApplicantEmail.value
    } else if (namesDiffer.value && !applicantEmailUserEdited.value) {
        // Names differ — clear any previous auto-fill so the user pastes the right one.
        applicantEmail.value = ''
    }
}

function onApplicantEmailInput(e: Event) {
    const target = e.target as HTMLInputElement
    applicantEmail.value = target.value
    applicantEmailUserEdited.value = target.value.trim() !== ''
}

async function assignCandidateFile(file: File): Promise<{ ok: boolean; slot: CandidateSlot; replaced: boolean; error?: string }> {
    let header = ''
    try {
        header = await readFirstLine(file)
    } catch {
        return { ok: false, slot: null, replaced: false, error: `Could not read ${file.name}.` }
    }
    const slot = classifyHeader(header)
    if (!slot) {
        return {
            ok: false,
            slot: null,
            replaced: false,
            error: `${file.name}: header doesn't match Enrolment / Summary / Marksheet format.`,
        }
    }
    let replaced = false
    if (slot === 'enrolment') {
        replaced = !!enrolmentFile.value
        enrolmentFile.value = file
        await tryReadEnrolmentNames(file)
    } else if (slot === 'summary') {
        replaced = !!summaryFile.value
        summaryFile.value = file
    } else if (slot === 'marksheet') {
        replaced = !!marksheetFile.value
        marksheetFile.value = file
    }
    return { ok: true, slot, replaced }
}

async function handleCandidateFiles(fileList: FileList | File[]) {
    candidateError.value = null
    candidateClassifyNote.value = ''
    candidateExtrasWarning.value = ''
    candidatePreview.value = null

    const files = Array.from(fileList)
    if (files.length === 0) return

    const errors: string[] = []
    const replacedSlots: string[] = []
    let acceptedCount = 0
    const extras: string[] = []

    for (const f of files) {
        if (acceptedCount >= 3) {
            extras.push(f.name)
            continue
        }
        const res = await assignCandidateFile(f)
        if (!res.ok) {
            if (res.error) errors.push(res.error)
            continue
        }
        acceptedCount++
        if (res.replaced && res.slot) {
            const label = res.slot.charAt(0).toUpperCase() + res.slot.slice(1)
            replacedSlots.push(`Replaced previous ${label} file`)
        }
    }

    if (errors.length) candidateError.value = errors.join(' ')
    if (replacedSlots.length) candidateClassifyNote.value = replacedSlots.join(' · ')
    if (extras.length) candidateExtrasWarning.value = `Ignored ${extras.length} extra file(s): ${extras.join(', ')}. Drop one file per slot.`
}

function onCandidateFilesSelected(e: Event) {
    const target = e.target as HTMLInputElement
    if (target.files && target.files.length) {
        handleCandidateFiles(target.files)
    }
    // Reset so picking the same files again fires change.
    if (target) target.value = ''
}

function onCandidateDrop(e: DragEvent) {
    e.preventDefault()
    candidateDragOver.value = false
    if (e.dataTransfer?.files?.length) {
        handleCandidateFiles(e.dataTransfer.files)
    }
}
function onCandidateDragOver(e: DragEvent) {
    e.preventDefault()
    candidateDragOver.value = true
}
function onCandidateDragLeave() {
    candidateDragOver.value = false
}
function openCandidatePicker() {
    candidateInputRef.value?.click()
}
function onCandidateDropZoneKey(e: KeyboardEvent) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault()
        openCandidatePicker()
    }
}

function clearEnrolment() {
    enrolmentFile.value = null
    submitterName.value = ''
    applicantName.value = ''
    autoApplicantEmail.value = ''
    if (!applicantEmailUserEdited.value) applicantEmail.value = ''
    candidatePreview.value = null
    candidateError.value = null
}
function clearSummary() {
    summaryFile.value = null
    candidatePreview.value = null
    candidateError.value = null
}
function clearMarksheet() {
    marksheetFile.value = null
    candidatePreview.value = null
    candidateError.value = null
}
function clearAllCandidate() {
    enrolmentFile.value = null
    summaryFile.value = null
    marksheetFile.value = null
    submitterName.value = ''
    applicantName.value = ''
    autoApplicantEmail.value = ''
    if (!applicantEmailUserEdited.value) applicantEmail.value = ''
    candidatePreview.value = null
    candidateError.value = null
    candidateClassifyNote.value = ''
    candidateExtrasWarning.value = ''
}

const applicantEmailHelp = computed(() => {
    if (!enrolmentFile.value) {
        return 'Auto-fills when you select an Enrolment CSV.'
    }
    if (namesDiffer.value) {
        return `Submitter (${submitterName.value}) and Applicant (${applicantName.value}) differ — paste the applicant email from the Trinity order screen.`
    }
    if (namesMatch.value) {
        return 'Pre-filled from Submitter (names match). Edit if the applicant is actually a different person.'
    }
    return ''
})

// When reuse is on and no fresh order file has been dropped, fall back to the
// order file remembered from the last commit.
const effectiveEnrolmentFile = computed(() =>
    (reuseOrderFile.value && !enrolmentFile.value) ? previousEnrolmentFile.value : enrolmentFile.value
)
// True while we're actively reusing the stored order file — the form then
// collapses from three slots to two.
const reusingOrderFile = computed(() =>
    reuseOrderFile.value && !!previousEnrolmentFile.value && !enrolmentFile.value
)

const allCandidateFilesPicked = computed(() =>
    !!effectiveEnrolmentFile.value && !!summaryFile.value && !!marksheetFile.value
)

async function submitCandidatePreview() {
    if (!allCandidateFilesPicked.value) {
        candidateError.value = reusingOrderFile.value
            ? 'The Summary and Marksheet are required.'
            : 'All three CSVs are required.'
        return
    }
    candidateBusy.value = true
    candidateError.value = null
    candidatePreview.value = null

    const fd = new FormData()
    fd.append('enrolment', effectiveEnrolmentFile.value!)
    fd.append('summary', summaryFile.value!)
    fd.append('marksheet', marksheetFile.value!)
    if (dob.value) fd.append('date_of_birth', dob.value)
    if (applicantEmail.value) fd.append('applicant_email', applicantEmail.value)

    try {
        const res = await fetch('/admin/imports/preview-candidate', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        })
        if (!res.ok) {
            const data = await res.json().catch(() => ({}))
            candidateError.value = data.error || data.message || `Preview failed (${res.status}).`
        } else {
            candidatePreview.value = await res.json()

            // Reusing the same order → same submitter / teacher / applicant,
            // so carry the confirmed role, teacher, school and applicant email
            // forward instead of re-deriving from the suggestion each time. The
            // fields stay editable in case one candidate needs a different role.
            if (reusingOrderFile.value && previousRole.value) {
                chosenRole.value = previousRole.value
                teacherContactId.value = previousTeacherContactId.value
                teacherName.value = previousTeacherName.value
                teacherEmail.value = previousTeacherEmail.value
                schoolName.value = previousSchoolName.value
                schoolId.value = previousSchoolId.value
                if (previousApplicantEmail.value && !applicantEmail.value) {
                    applicantEmail.value = previousApplicantEmail.value
                }
            } else {
                // Pre-fill the role selector from the suggestion (the human still
                // confirms). When the suggestion matched an existing teacher /
                // school admin, carry its id so we reuse that exact contact;
                // otherwise pre-fill the teacher fields from the applicant.
                const sug = candidatePreview.value?.roleSuggestion
                chosenRole.value = sug?.role ?? null
                const teacherish = sug?.role === 'teacher' || sug?.role === 'school_admin'
                if (teacherish && sug?.matched_contact) {
                    teacherContactId.value = sug.matched_contact.id
                    teacherName.value = sug.matched_contact.name
                    teacherEmail.value = ''
                } else {
                    teacherContactId.value = null
                    teacherName.value = candidatePreview.value?.candidate.applicant_name ?? ''
                    teacherEmail.value = candidatePreview.value?.derivedEmail ?? ''
                }
                // School fields start from whatever Trinity gave us (usually
                // blank on digital), to be confirmed for the school-admin role.
                schoolName.value = candidatePreview.value?.school_name ?? ''
                onSchoolInput()
            }
        }
    } catch (err: unknown) {
        candidateError.value = err instanceof Error ? err.message : 'Preview failed.'
    } finally {
        candidateBusy.value = false
    }
}

function commitCandidate() {
    if (!allCandidateFilesPicked.value || !canCommit.value) return
    const form = useForm({
        enrolment: effectiveEnrolmentFile.value as File,
        summary: summaryFile.value as File,
        marksheet: marksheetFile.value as File,
        date_of_birth: dob.value || null,
        applicant_email: applicantEmail.value || null,
        booking_role: chosenRole.value,
        teacher_contact_id: teacherContactId.value,
        teacher_name: roleIsTeacherish.value ? teacherName.value || null : null,
        teacher_email: roleIsTeacherish.value ? teacherEmail.value || null : null,
        school_id: roleIsSchoolAdmin.value ? schoolId.value : null,
        school_name: roleIsSchoolAdmin.value ? schoolName.value || null : null,
    })
    form.post('/admin/imports/commit-candidate', {
        forceFormData: true,
        onSuccess: () => {
            // Remember the order file so the next candidate can reuse it.
            previousEnrolmentFile.value = effectiveEnrolmentFile.value
            reuseOrderFile.value = true
            // Carry the submitter-level choices forward for the next candidate
            // of the same order (same submitter / teacher / applicant email).
            previousRole.value = chosenRole.value
            previousTeacherContactId.value = teacherContactId.value
            previousTeacherName.value = teacherName.value
            previousTeacherEmail.value = teacherEmail.value
            previousSchoolName.value = schoolName.value
            previousSchoolId.value = schoolId.value
            previousApplicantEmail.value = applicantEmail.value
            enrolmentFile.value = null
            summaryFile.value = null
            marksheetFile.value = null
            dob.value = ''
            applicantEmail.value = ''
            applicantEmailUserEdited.value = false
            autoApplicantEmail.value = ''
            candidatePreview.value = null
            submitterName.value = ''
            applicantName.value = ''
            candidateClassifyNote.value = ''
            candidateExtrasWarning.value = ''
            chosenRole.value = null
            teacherName.value = ''
            teacherEmail.value = ''
            teacherContactId.value = null
            schoolName.value = ''
            schoolId.value = null
        },
    })
}

function inputClass() {
    return 'w-full rounded-lg border border-brand-border bg-brand-surface px-4 py-3 text-base text-brand-text focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent'
}

// Human-readable summary for the Recent Imports table — replaces the raw
// JSON dump so the table reads at a glance.
function formatRunSummary(run: { type: string; summary: Record<string, unknown> | null }): string {
    const s = run.summary ?? {}
    if (run.type === 'candidate_triple') {
        const name = (s.candidate_name as string) || 'Candidate'
        const verb = s.created_entry ? 'Created' : (s.updated_entry ? 'Updated' : 'No change')
        return `${verb} — ${name}`
    }
    if (run.type === 'bulk_orders') {
        const year = s.year ?? '?'
        const quarter = s.quarter ?? '?'
        const created = s.created ?? 0
        const updated = s.updated ?? 0
        return `Q${quarter} ${year}: ${created} created, ${updated} updated`
    }
    if (run.type === 'enrolment_list') {
        const order = s.order_number ?? '?'
        const created = s.created ?? 0
        const updated = s.updated ?? 0
        return `Enrolment ${order}: ${created} created, ${updated} updated`
    }
    return JSON.stringify(s)
}
</script>

<template>
    <div class="mx-auto w-full max-w-screen-xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center gap-4">
            <Upload class="h-8 w-8 text-brand-accent" />
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-text-soft">Admin</p>
                <h1 class="text-2xl font-bold text-brand-text">Import</h1>
                <p class="mt-1 text-sm text-brand-text-soft">Load Trinity&rsquo;s exports in this order: 1 the orders, 2 each order&rsquo;s candidates, 3 each candidate&rsquo;s results once they are out.</p>
            </div>
        </div>

        <!-- ───────── Box 0: A whole folder ───────── -->
        <section class="mt-6 rounded-xl border border-brand-accent/40 bg-brand-surface p-5">
            <div class="mb-4 flex items-center gap-3">
                <FolderOpen class="h-6 w-6 text-brand-accent" />
                <div>
                    <h2 class="text-xl font-semibold text-brand-text">Quickest: a whole folder at once</h2>
                    <p class="text-sm text-brand-text-soft">Drop the quarter&rsquo;s download folder (e.g. <span class="font-mono">Trinity Q4 2026</span>). Every order&rsquo;s candidates are added, then every result. Check the list, fill in any missing email, then press Import once.</p>
                </div>
            </div>

            <div
                role="button"
                tabindex="0"
                aria-label="Drop a folder here or press Enter to choose one"
                :class="[
                    'flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-6 text-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent',
                    folderDragOver ? 'border-brand-accent bg-brand-accent/10' : 'border-brand-border bg-brand-surface-soft hover:border-brand-accent/60',
                ]"
                @click="folderInputRef?.click()"
                @keydown.enter.prevent="folderInputRef?.click()"
                @dragover.prevent="folderDragOver = true"
                @dragleave="folderDragOver = false"
                @drop="onFolderDrop"
            >
                <UploadCloud class="h-6 w-6 text-brand-accent" />
                <p v-if="!folderFiles.length" class="mt-2 text-sm text-brand-text">Drop the folder here, or <span class="font-semibold text-brand-accent">choose a folder</span></p>
                <p v-else class="mt-2 text-sm text-brand-text"><span class="font-mono">{{ folderName }}</span> &middot; {{ folderFiles.length }} CSV files</p>
            </div>
            <input ref="folderInputRef" type="file" webkitdirectory multiple class="hidden" @change="onFolderSelected" />

            <div v-if="folderBusy" class="mt-4 flex items-center gap-2 text-sm text-brand-text-soft">
                <Loader2 class="h-4 w-4 animate-spin" /> Working&hellip;
            </div>

            <div v-if="folderError" class="mt-4 flex items-start gap-2 rounded-lg border border-brand-danger/40 bg-brand-danger/10 p-3 text-sm text-brand-danger">
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ folderError }}</span>
            </div>

            <div v-if="folderDone" class="mt-4 rounded-lg border border-brand-success/40 bg-brand-success/10 p-3 text-sm text-brand-text">
                <div class="flex items-center gap-2 font-semibold"><CheckCircle2 class="h-4 w-4 text-brand-success" /> Imported {{ folderDone.orders }} orders and {{ folderDone.candidates }} results.</div>
                <ul v-if="folderDone.skipped.length" class="mt-2 list-disc space-y-1 pl-5 text-brand-danger">
                    <li v-for="sk in folderDone.skipped" :key="sk.key"><span class="font-mono">{{ folderLabel(sk.key) }}</span>: {{ sk.reason }}</li>
                </ul>
            </div>

            <div v-if="folderPreview" class="mt-5 space-y-4">
                <div class="rounded-lg border border-brand-border bg-brand-surface-soft p-4 text-sm">
                    <h3 class="mb-2 text-base font-semibold text-brand-text">Orders ({{ folderPreview.orders.length }})</h3>
                    <ul class="space-y-1">
                        <li v-for="o in folderPreview.orders" :key="o.key" class="flex flex-wrap gap-x-3">
                            <span class="font-mono">{{ o.order_number }}</span>
                            <span v-if="o.error" class="text-brand-danger">{{ o.error }}</span>
                            <span v-else-if="!o.found" class="text-brand-danger">Order not found &mdash; import the orders list first</span>
                            <span v-else class="text-brand-text-soft">{{ o.to_create }} new, {{ o.to_update }} already in</span>
                        </li>
                    </ul>
                </div>

                <div class="rounded-lg border border-brand-border bg-brand-surface-soft p-4 text-sm">
                    <h3 class="mb-2 text-base font-semibold text-brand-text">Results ({{ folderReadyCandidates.length }})</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="text-xs uppercase text-brand-text-soft">
                                <tr>
                                    <th class="py-2 pr-3">Candidate</th>
                                    <th class="py-2 pr-3">Exam</th>
                                    <th class="py-2 pr-3">Result</th>
                                    <th class="py-2 pr-3">Booked by</th>
                                    <th class="py-2 pr-3">Role</th>
                                    <th class="py-2 pr-3">Teacher / applicant email</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in folderPreview.candidates" :key="c.key" class="border-t border-brand-border align-top">
                                    <template v-if="c.error">
                                        <td class="py-2 pr-3 font-mono">{{ folderLabel(c.folder) }}</td>
                                        <td colspan="5" class="py-2 pr-3 text-brand-danger">{{ c.error }}</td>
                                    </template>
                                    <template v-else>
                                        <td class="py-2 pr-3 font-medium text-brand-text">{{ c.candidate_name }}</td>
                                        <td class="py-2 pr-3">{{ c.instrument || 'Instrument?' }} {{ c.grade }}</td>
                                        <td class="py-2 pr-3">{{ c.result }} ({{ c.score }})</td>
                                        <td class="py-2 pr-3">
                                            {{ c.applicant_name || '—' }}
                                            <span v-if="c.submitter_name && c.submitter_name !== c.applicant_name" class="block text-xs text-brand-text-soft">via {{ c.submitter_name }}</span>
                                            <span v-for="(w, i) in c.warnings" :key="i" class="block text-xs text-brand-danger">{{ w }}</span>
                                        </td>
                                        <td class="py-2 pr-3">
                                            <select v-model="folderDecisions[c.key].role" :class="inputClass()" :title="c.role_reason">
                                                <option :value="null" disabled>Choose&hellip;</option>
                                                <option v-for="r in roleOptions" :key="r.value" :value="r.value">{{ r.label }}</option>
                                            </select>
                                        </td>
                                        <td class="space-y-1 py-2 pr-3">
                                            <input
                                                v-if="folderTeacherish(c.key)"
                                                v-model="folderDecisions[c.key].teacher_name"
                                                type="text"
                                                placeholder="Teacher name"
                                                :class="inputClass()"
                                                @input="onFolderTeacherNameInput(c.key)"
                                            />
                                            <input
                                                v-if="c.needs_email"
                                                v-model="folderDecisions[c.key].applicant_email"
                                                type="email"
                                                :placeholder="`${c.applicant_name}'s email (required)`"
                                                :class="inputClass()"
                                            />
                                        </td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p v-if="folderPreview.ignored.length" class="text-xs text-brand-text-soft">Skipped {{ folderPreview.ignored.length }} file(s) that aren&rsquo;t Trinity exports.</p>

                <div class="flex flex-wrap items-center gap-3">
                    <MyButtonConstructor variant="success" size="medium" :disabled="folderBusy || folderBlocked.length > 0" @click="commitFolder">
                        Import {{ folderPreview.orders.length }} orders and {{ folderReadyCandidates.length }} results
                    </MyButtonConstructor>
                    <span v-if="folderBlocked.length" class="text-sm text-brand-danger">{{ folderBlocked.length }} still need a role or an email</span>
                </div>
            </div>
        </section>

        <!-- ───────── Box 1: Orders ───────── -->
        <section class="mt-6 rounded-xl border border-brand-border bg-brand-surface p-5">
            <div class="mb-4 flex items-center gap-3">
                <Database class="h-6 w-6 text-brand-accent" />
                <div>
                    <h2 class="text-xl font-semibold text-brand-text">1. Orders</h2>
                    <p class="text-sm text-brand-text-soft">Trinity&rsquo;s order list: one row per order (Requested Start Date, Order #, Candidates, Venue, Order Status). Pick the quarter; orders starting in it are added. Loading the same file again changes nothing.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-brand-text">Orders CSV</label>
                    <div
                        role="button"
                        tabindex="0"
                        :aria-label="ordersFile ? `Selected ${ordersFile.name}. Press Enter to replace.` : 'Drop CSV here or press Enter to browse'"
                        :class="[
                            'flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-6 text-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent',
                            ordersDragOver
                                ? 'border-brand-accent bg-brand-accent/10'
                                : 'border-brand-border bg-brand-surface-soft hover:border-brand-accent/60',
                        ]"
                        @click="openOrdersPicker"
                        @keydown="onOrdersDropZoneKey"
                        @dragover="onOrdersDragOver"
                        @dragleave="onOrdersDragLeave"
                        @drop="onOrdersDrop"
                    >
                        <UploadCloud class="h-6 w-6 text-brand-accent" />
                        <p v-if="!ordersFile" class="mt-2 text-sm text-brand-text">
                            Drop a CSV here, or <span class="font-semibold text-brand-accent">browse</span>
                        </p>
                        <p v-if="!ordersFile" class="mt-1 text-xs text-brand-text-soft">.csv only · single file</p>
                        <div v-else class="mt-2 flex items-center gap-2 text-sm text-brand-text">
                            <FileText class="h-4 w-4 text-brand-accent" />
                            <span class="font-mono">{{ ordersFile.name }}</span>
                            <button
                                type="button"
                                class="ml-1 inline-flex items-center gap-1 rounded-md border border-brand-border bg-brand-surface px-2 py-0.5 text-xs text-brand-text-soft hover:text-brand-danger"
                                @click.stop="clearOrdersFile"
                            >
                                <X class="h-3 w-3" /> Remove
                            </button>
                        </div>
                    </div>
                    <input
                        ref="ordersInputRef"
                        type="file"
                        accept=".csv,.CSV,.txt,.TXT,.tsv,.TSV"
                        class="hidden"
                        @change="onOrdersFileSelected"
                    />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-brand-text">Year</label>
                        <select v-model.number="ordersYear" :class="inputClass()">
                            <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-brand-text">Quarter</label>
                        <select v-model.number="ordersQuarter" :class="inputClass()">
                            <option v-for="q in quarterOptions" :key="q" :value="q">Q{{ q }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div v-if="ordersError" class="mt-4 flex items-start gap-2 rounded-lg border border-brand-danger/40 bg-brand-danger/10 p-3 text-sm text-brand-danger">
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ ordersError }}</span>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <MyButtonConstructor variant="primary" size="medium" :disabled="!ordersFile || ordersBusy" @click="submitOrdersPreview">
                    <Loader2 v-if="ordersBusy" class="h-4 w-4 animate-spin" />
                    <span v-else>Preview</span>
                </MyButtonConstructor>
                <MyButtonConstructor v-if="ordersPreview" variant="success" size="medium" @click="commitOrders">
                    Commit ({{ ordersPreview.totals.to_create }} new, {{ ordersPreview.totals.to_update }} update)
                </MyButtonConstructor>
            </div>

            <div v-if="ordersPreview" class="mt-5 rounded-lg border border-brand-border bg-brand-surface-soft p-4">
                <h3 class="mb-3 text-base font-semibold text-brand-text">Preview</h3>
                <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                    <div><span class="text-brand-text-soft">Rows in CSV:</span> {{ ordersPreview.totals.rows_in_csv }}</div>
                    <div><span class="text-brand-text-soft">In quarter:</span> {{ ordersPreview.totals.in_quarter }}</div>
                    <div><span class="text-brand-text-soft">Filtered out:</span> {{ ordersPreview.totals.filtered_out }}</div>
                    <div class="font-semibold"><span class="text-brand-text-soft">To create:</span> {{ ordersPreview.totals.to_create }}</div>
                    <div class="font-semibold"><span class="text-brand-text-soft">To update:</span> {{ ordersPreview.totals.to_update }}</div>
                </div>

                <details v-if="ordersPreview.toCreate.length" class="mt-4">
                    <summary class="cursor-pointer text-sm font-medium text-brand-accent">Show new orders ({{ ordersPreview.toCreate.length }})</summary>
                    <ul class="mt-2 space-y-1 text-sm text-brand-text">
                        <li v-for="(o, i) in ordersPreview.toCreate" :key="i" class="font-mono">
                            {{ o.order_number }} — {{ o.delivery_method }} — {{ o.requested_start_date }} — {{ o.candidates }} candidates
                        </li>
                    </ul>
                </details>
                <details v-if="ordersPreview.toUpdate.length" class="mt-4">
                    <summary class="cursor-pointer text-sm font-medium text-brand-accent">Show updates ({{ ordersPreview.toUpdate.length }})</summary>
                    <ul class="mt-2 space-y-1 text-sm text-brand-text">
                        <li v-for="(o, i) in ordersPreview.toUpdate" :key="i" class="font-mono">
                            {{ o.order_number }} — {{ o.delivery_method }} — {{ o.requested_start_date }}
                        </li>
                    </ul>
                </details>
            </div>
        </section>

        <!-- ───────── Box 2: Candidates, before results ───────── -->
        <section class="mt-6 rounded-xl border border-brand-border bg-brand-surface p-5">
            <div class="mb-4 flex items-center gap-3">
                <FileText class="h-6 w-6 text-brand-accent" />
                <div>
                    <h2 class="text-xl font-semibold text-brand-text">2. Candidates, before results</h2>
                    <p class="text-sm text-brand-text-soft">For one order: open it on Trinity Online and use <span class="font-semibold text-brand-text">Generate Summary of Entries</span>. One row per candidate (Examination, Candidate Number, Candidate Name, Price, Applicant). Type that order&rsquo;s number. Results are added later in box 3.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-brand-text">Enrolment CSV</label>
                    <div
                        role="button"
                        tabindex="0"
                        :aria-label="enrolFile ? `Selected ${enrolFile.name}. Press Enter to replace.` : 'Drop enrolment CSV here or press Enter to browse'"
                        :class="[
                            'flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-6 text-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent',
                            enrolDragOver ? 'border-brand-accent bg-brand-accent/10' : 'border-brand-border bg-brand-surface-soft hover:border-brand-accent/60',
                        ]"
                        @click="openEnrolPicker"
                        @keydown="onEnrolDropZoneKey"
                        @dragover="onEnrolDragOver"
                        @dragleave="onEnrolDragLeave"
                        @drop="onEnrolDrop"
                    >
                        <UploadCloud class="h-6 w-6 text-brand-accent" />
                        <p v-if="!enrolFile" class="mt-2 text-sm text-brand-text">Drop the enrolment CSV here, or <span class="font-semibold text-brand-accent">browse</span></p>
                        <p v-if="!enrolFile" class="mt-1 text-xs text-brand-text-soft">.csv only · all candidates on one order</p>
                        <div v-else class="mt-2 flex items-center gap-2 text-sm text-brand-text">
                            <FileText class="h-4 w-4 text-brand-accent" />
                            <span class="font-mono">{{ enrolFile.name }}</span>
                            <button type="button" class="ml-1 inline-flex items-center gap-1 rounded-md border border-brand-border bg-brand-surface px-2 py-0.5 text-xs text-brand-text-soft hover:text-brand-danger" @click.stop="clearEnrolFile">
                                <X class="h-3 w-3" /> Remove
                            </button>
                        </div>
                    </div>
                    <input ref="enrolInputRef" type="file" accept=".csv,.CSV,.txt,.TXT,.tsv,.TSV" class="hidden" @change="onEnrolFileSelected" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-brand-text">Order Number</label>
                    <input v-model="enrolOrderNumber" type="text" placeholder="1-17521428644" :class="inputClass()" />
                    <p class="mt-1 text-xs text-brand-text-soft">Copy it from the top of the Trinity order page.</p>
                </div>
            </div>

            <div v-if="enrolError" class="mt-4 flex items-start gap-2 rounded-lg border border-brand-danger/40 bg-brand-danger/10 p-3 text-sm text-brand-danger">
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ enrolError }}</span>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <MyButtonConstructor variant="primary" size="medium" :disabled="!enrolFile || !enrolOrderNumber || enrolBusy" @click="submitEnrolPreview">
                    <Loader2 v-if="enrolBusy" class="h-4 w-4 animate-spin" />
                    <span v-else>Preview</span>
                </MyButtonConstructor>
                <MyButtonConstructor v-if="enrolPreview && enrolPreview.order" variant="success" size="medium" @click="commitEnrolList">
                    Commit ({{ enrolPreview.totals.to_create }} new, {{ enrolPreview.totals.to_update }} update)
                </MyButtonConstructor>
            </div>

            <div v-if="enrolPreview" class="mt-5 rounded-lg border border-brand-border bg-brand-surface-soft p-4">
                <div v-if="enrolPreview.warnings.length" class="mb-4 rounded-lg border border-brand-warning/40 bg-brand-warning/10 p-3 text-sm text-brand-danger">
                    <ul class="list-disc space-y-1 pl-5">
                        <li v-for="(w, i) in enrolPreview.warnings" :key="i">{{ w }}</li>
                    </ul>
                </div>
                <h3 class="mb-3 text-base font-semibold text-brand-text">Preview</h3>
                <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div><span class="text-brand-text-soft">Order:</span> {{ enrolPreview.order?.trinity_order_number || 'NOT FOUND' }}</div>
                    <div><span class="text-brand-text-soft">{{ enrolPreview.submitters.length > 1 ? `Booked by ${enrolPreview.submitters.length}:` : 'Booked by:' }}</span> {{ enrolPreview.submitters.join(', ') || '—' }}</div>
                    <div><span class="text-brand-text-soft">Candidates:</span> {{ enrolPreview.totals.rows }}</div>
                    <div class="font-semibold"><span class="text-brand-text-soft">Commission est.:</span> &pound;{{ enrolPreview.totals.commission_estimate.toFixed(2) }}</div>
                    <div><span class="text-brand-text-soft">To create:</span> {{ enrolPreview.totals.to_create }}</div>
                    <div><span class="text-brand-text-soft">Already present:</span> {{ enrolPreview.totals.to_update }}</div>
                    <div><span class="text-brand-text-soft">Total fees:</span> &pound;{{ enrolPreview.totals.total_fees.toFixed(2) }}</div>
                </div>
                <details v-if="enrolPreview.toCreate.length" class="mt-4">
                    <summary class="cursor-pointer text-sm font-medium text-brand-accent">Show new candidates ({{ enrolPreview.toCreate.length }})</summary>
                    <ul class="mt-2 space-y-1 text-sm text-brand-text">
                        <li v-for="(c, i) in enrolPreview.toCreate" :key="i" class="font-mono">
                            {{ c.candidate_name }} — {{ c.grade }} — {{ enrolInstrumentName(c) }}
                        </li>
                    </ul>
                </details>
            </div>
        </section>

        <!-- ───────── Box 3: Results, one candidate at a time ───────── -->
        <section class="mt-6 rounded-xl border border-brand-border bg-brand-surface p-5">
            <div class="mb-4 flex items-center gap-3">
                <FileText class="h-6 w-6 text-brand-accent" />
                <div>
                    <h2 class="text-xl font-semibold text-brand-text">3. Results, one candidate at a time</h2>
                    <p class="text-sm text-brand-text-soft">Once results are out: that candidate&rsquo;s three Trinity files, Enrolment, Summary and Marksheet. Drop them together; they are sorted by their columns. Adds the score, result, instrument and grade.</p>
                </div>
            </div>

            <div>
                <div class="mb-1 flex items-center justify-between">
                    <label class="block text-sm font-medium text-brand-text">Candidate CSVs (Enrolment + Summary + Marksheet)</label>
                    <button
                        v-if="enrolmentFile || summaryFile || marksheetFile"
                        type="button"
                        class="text-xs font-medium text-brand-text-soft hover:text-brand-danger"
                        @click="clearAllCandidate"
                    >
                        Clear all
                    </button>
                </div>

                <div v-if="previousEnrolmentFile" class="mb-3 flex items-start gap-2 rounded-lg border border-brand-border bg-brand-surface-soft px-3 py-2">
                    <input
                        id="reuseOrderFile"
                        v-model="reuseOrderFile"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-brand-border text-brand-accent focus:ring-brand-accent"
                    />
                    <label for="reuseOrderFile" class="text-sm text-brand-text">
                        Reuse previous order file
                        <span class="font-mono text-xs text-brand-text-soft">({{ previousEnrolmentFile?.name }})</span>
                        — then just drop the Summary + Marksheet for each candidate.
                    </label>
                </div>

                <div
                    role="button"
                    tabindex="0"
                    aria-label="Drop up to three candidate CSVs here or press Enter to browse"
                    :class="[
                        'flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-8 text-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent',
                        candidateDragOver
                            ? 'border-brand-accent bg-brand-accent/10'
                            : 'border-brand-border bg-brand-surface-soft hover:border-brand-accent/60',
                    ]"
                    @click="openCandidatePicker"
                    @keydown="onCandidateDropZoneKey"
                    @dragover="onCandidateDragOver"
                    @dragleave="onCandidateDragLeave"
                    @drop="onCandidateDrop"
                >
                    <UploadCloud class="h-7 w-7 text-brand-accent" />
                    <p class="mt-2 text-sm text-brand-text">
                        Drop {{ reusingOrderFile ? 'the 2 result CSVs' : 'up to 3 CSVs' }} here, or <span class="font-semibold text-brand-accent">browse</span>
                    </p>
                    <p class="mt-1 text-xs text-brand-text-soft">Files are auto-classified into Enrolment, Summary, and Marksheet by their headers.</p>
                </div>
                <input
                    ref="candidateInputRef"
                    type="file"
                    accept=".csv,.CSV,.txt,.TXT,.tsv,.TSV"
                    multiple
                    class="hidden"
                    @change="onCandidateFilesSelected"
                />

                <p v-if="reusingOrderFile" class="mt-3 text-xs text-brand-success">
                    Using previous order file: <span class="font-mono">{{ previousEnrolmentFile?.name }}</span> — drop just the Summary + Marksheet below.
                </p>
                <div class="mt-3 grid grid-cols-1 gap-2" :class="reusingOrderFile ? 'sm:grid-cols-2' : 'sm:grid-cols-3'">
                    <div
                        v-if="!reusingOrderFile"
                        :class="[
                            'flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm',
                            enrolmentFile
                                ? 'border-brand-success/40 bg-brand-success/10 text-brand-text'
                                : 'border-brand-border bg-brand-surface text-brand-text-soft',
                        ]"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <FileText :class="enrolmentFile ? 'h-4 w-4 shrink-0 text-brand-success' : 'h-4 w-4 shrink-0 text-brand-text-soft'" />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide">Enrolment</p>
                                <p class="truncate font-mono text-xs">{{ enrolmentFile ? enrolmentFile.name : '—' }}</p>
                            </div>
                        </div>
                        <button
                            v-if="enrolmentFile"
                            type="button"
                            class="shrink-0 text-brand-text-soft hover:text-brand-danger"
                            aria-label="Remove Enrolment file"
                            @click.stop="clearEnrolment"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                    <div
                        :class="[
                            'flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm',
                            summaryFile
                                ? 'border-brand-success/40 bg-brand-success/10 text-brand-text'
                                : 'border-brand-border bg-brand-surface text-brand-text-soft',
                        ]"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <FileText :class="summaryFile ? 'h-4 w-4 shrink-0 text-brand-success' : 'h-4 w-4 shrink-0 text-brand-text-soft'" />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide">Summary</p>
                                <p class="truncate font-mono text-xs">{{ summaryFile ? summaryFile.name : '—' }}</p>
                            </div>
                        </div>
                        <button
                            v-if="summaryFile"
                            type="button"
                            class="shrink-0 text-brand-text-soft hover:text-brand-danger"
                            aria-label="Remove Summary file"
                            @click.stop="clearSummary"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                    <div
                        :class="[
                            'flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm',
                            marksheetFile
                                ? 'border-brand-success/40 bg-brand-success/10 text-brand-text'
                                : 'border-brand-border bg-brand-surface text-brand-text-soft',
                        ]"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <FileText :class="marksheetFile ? 'h-4 w-4 shrink-0 text-brand-success' : 'h-4 w-4 shrink-0 text-brand-text-soft'" />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide">Marksheet</p>
                                <p class="truncate font-mono text-xs">{{ marksheetFile ? marksheetFile.name : '—' }}</p>
                            </div>
                        </div>
                        <button
                            v-if="marksheetFile"
                            type="button"
                            class="shrink-0 text-brand-text-soft hover:text-brand-danger"
                            aria-label="Remove Marksheet file"
                            @click.stop="clearMarksheet"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <p v-if="candidateClassifyNote" class="mt-2 text-xs text-brand-text-soft">{{ candidateClassifyNote }}</p>
                <p v-if="candidateExtrasWarning" class="mt-2 text-xs text-brand-danger">{{ candidateExtrasWarning }}</p>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-brand-text">Date of Birth</label>
                    <input
                        v-model="dob"
                        type="text"
                        inputmode="numeric"
                        placeholder="DD/MM/YYYY"
                        pattern="\d{1,2}[/\-.]\d{1,2}[/\-.]\d{4}"
                        :class="inputClass()"
                    />
                    <p class="mt-1 text-xs text-brand-text-soft">Read from the Enrolment file when Trinity includes it. Type a date only if it doesn't, or to change it.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-brand-text">Applicant Email</label>
                    <input
                        :value="applicantEmail"
                        type="email"
                        :class="inputClass()"
                        placeholder="parent@example.com"
                        @input="onApplicantEmailInput"
                    />
                    <p v-if="applicantEmailHelp" class="mt-1 text-xs text-brand-text-soft">{{ applicantEmailHelp }}</p>
                </div>
            </div>

            <div v-if="candidateError" class="mt-4 flex items-start gap-2 rounded-lg border border-brand-danger/40 bg-brand-danger/10 p-3 text-sm text-brand-danger">
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ candidateError }}</span>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <MyButtonConstructor variant="primary" size="medium" :disabled="!allCandidateFilesPicked || candidateBusy" @click="submitCandidatePreview">
                    <Loader2 v-if="candidateBusy" class="h-4 w-4 animate-spin" />
                    <span v-else>Preview</span>
                </MyButtonConstructor>
                <MyButtonConstructor v-if="candidatePreview" variant="success" size="medium" :disabled="!canCommit" @click="commitCandidate">
                    Commit
                </MyButtonConstructor>
                <span v-if="candidatePreview && !canCommit" class="text-sm text-brand-text-soft">
                    Confirm the role below before committing.
                </span>
            </div>

            <div v-if="candidatePreview" class="mt-5 rounded-lg border border-brand-border bg-brand-surface-soft p-4">
                <h3 class="mb-3 text-base font-semibold text-brand-text">Preview</h3>

                <div v-if="candidatePreview.warnings.length" class="mb-4 rounded-lg border-2 border-brand-danger bg-brand-danger p-4 text-white shadow-md">
                    <p class="flex items-center gap-2 text-base font-bold uppercase tracking-wide">
                        <span aria-hidden="true">⚠</span> Warnings
                    </p>
                    <ul class="mt-2 list-disc space-y-1 pl-6 text-sm font-medium">
                        <li v-for="(w, i) in candidatePreview.warnings" :key="i">{{ w }}</li>
                    </ul>
                </div>

                <!-- Role confirmation. Trinity gives us no teacher field, so we
                     confirm who the applicant is every time before committing,
                     pre-filled from an evidence-based suggestion. -->
                <div class="mb-4 rounded-lg border border-brand-border bg-brand-surface p-4">
                    <p class="mb-1 text-sm font-semibold text-brand-text">Who is this applicant?</p>
                    <p class="mb-3 text-xs text-brand-text-soft">{{ candidatePreview.roleSuggestion.reason }}</p>

                    <select v-model="chosenRole" class="w-full rounded-lg border border-brand-border bg-brand-surface px-4 py-3 text-base text-brand-text focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent">
                        <option :value="null" disabled>— Choose a role —</option>
                        <option value="self">Self — candidate entered themselves (not in draw)</option>
                        <option value="teacher">Teacher — in the prize draw</option>
                        <option value="school_admin">School admin — in the prize draw</option>
                        <option value="parent">Parent — not in the draw</option>
                    </select>

                    <div v-if="roleIsTeacherish" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-brand-text-soft">{{ roleIsSchoolAdmin ? 'School admin name' : 'Teacher name' }}</label>
                            <input
                                v-model="teacherName"
                                type="text"
                                :placeholder="roleIsSchoolAdmin ? 'Admin\'s name' : 'Teacher\'s name'"
                                class="w-full rounded-lg border border-brand-border bg-brand-surface px-4 py-3 text-base text-brand-text focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent"
                                @input="teacherContactId = null"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-brand-text-soft">{{ roleIsSchoolAdmin ? 'School admin email (optional)' : 'Teacher email (optional)' }}</label>
                            <input
                                v-model="teacherEmail"
                                type="email"
                                placeholder="name@example.com"
                                class="w-full rounded-lg border border-brand-border bg-brand-surface px-4 py-3 text-base text-brand-text focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent"
                                @input="teacherContactId = null"
                            />
                        </div>

                        <!-- School-admin only: which school this entry rolls up to. -->
                        <div v-if="roleIsSchoolAdmin" class="sm:col-span-2">
                            <label class="mb-1 block text-xs text-brand-text-soft">School (rolls up to this in the draw)</label>
                            <input
                                v-model="schoolName"
                                list="import-schools-list"
                                type="text"
                                placeholder="e.g. Learn Music Ltd"
                                class="w-full rounded-lg border border-brand-border bg-brand-surface px-4 py-3 text-base text-brand-text focus:border-brand-accent focus:outline-none focus:ring-1 focus:ring-brand-accent"
                                @input="onSchoolInput"
                            />
                            <datalist id="import-schools-list">
                                <option v-for="s in props.schools" :key="s.id" :value="s.name" />
                            </datalist>
                            <p class="mt-1 text-xs" :class="schoolId ? 'text-brand-accent' : 'text-brand-text-soft'">
                                {{ schoolId ? '✓ Existing school — entries roll up here.' : 'New school — will be created and linked.' }}
                            </p>
                        </div>

                        <p v-if="teacherContactId" class="text-xs text-brand-accent sm:col-span-2">
                            ✓ Using registered contact “{{ teacherName }}”. Edit the name to use a different one.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div><span class="text-brand-text-soft">Candidate:</span> {{ candidatePreview.candidate.candidate_name }}</div>
                    <div><span class="text-brand-text-soft">Candidate #:</span> {{ candidatePreview.candidate.candidate_number }}</div>
                    <div><span class="text-brand-text-soft">Applicant:</span> {{ candidatePreview.candidate.applicant_name }}</div>
                    <div><span class="text-brand-text-soft">Applicant Email:</span> {{ candidatePreview.derivedEmail || '—' }}</div>
                    <div><span class="text-brand-text-soft">Date of Birth:</span> {{ candidatePreview.candidate.date_of_birth || '—' }}</div>
                    <div><span class="text-brand-text-soft">Booking Role:</span> {{ chosenRole || '(choose above)' }}</div>
                    <div><span class="text-brand-text-soft">Order:</span> {{ candidatePreview.order?.trinity_order_number || 'NOT FOUND' }}</div>
                    <div><span class="text-brand-text-soft">Instrument:</span> {{ candidatePreview.instrument?.name || '(unmapped)' }}</div>
                    <div><span class="text-brand-text-soft">Grade:</span> {{ candidatePreview.grade || '—' }}</div>
                    <div><span class="text-brand-text-soft">Delivery:</span> {{ candidatePreview.delivery_method }}</div>
                    <div><span class="text-brand-text-soft">Fee:</span> £{{ candidatePreview.fee.toFixed(2) }}</div>
                    <div><span class="text-brand-text-soft">Score:</span> {{ candidatePreview.score }}</div>
                    <div><span class="text-brand-text-soft">Result:</span> {{ candidatePreview.result || '—' }}</div>
                    <div><span class="text-brand-text-soft">Exam Date:</span> {{ candidatePreview.exam_date || '—' }}</div>
                    <div><span class="text-brand-text-soft">{{ roleIsSchoolAdmin ? 'School admin:' : 'Teacher:' }}</span> {{ (roleIsTeacherish ? teacherName : candidatePreview.teacher_name) || '—' }}</div>
                    <div><span class="text-brand-text-soft">Subject Area:</span> {{ candidatePreview.subject_area || '—' }}</div>
                    <div><span class="text-brand-text-soft">School:</span> {{ (roleIsSchoolAdmin ? schoolName : candidatePreview.school_name) || '—' }}</div>
                </div>
            </div>
        </section>

        <!-- ───────── Recent Imports ───────── -->
        <section class="mt-6 rounded-xl border border-brand-border bg-brand-surface p-5">
            <div class="mb-4 flex items-center gap-3">
                <CheckCircle2 class="h-6 w-6 text-brand-accent" />
                <h2 class="text-xl font-semibold text-brand-text">Recent Imports</h2>
            </div>

            <div v-if="recent.length === 0" class="text-sm text-brand-text-soft">No imports recorded yet.</div>
            <table v-else class="stacked-table w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wider text-brand-text-soft">
                    <tr>
                        <th class="px-3 py-2">When</th>
                        <th class="px-3 py-2">Type</th>
                        <th class="px-3 py-2">File</th>
                        <th class="px-3 py-2">Summary</th>
                        <th class="px-3 py-2">By</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="run in recent" :key="run.id" class="border-t border-brand-border">
                        <td :data-label="'When'" class="px-3 py-2 font-mono text-brand-text">{{ run.created_at }}</td>
                        <td :data-label="'Type'" class="px-3 py-2 text-brand-text">{{ run.type }}</td>
                        <td :data-label="'File'" class="px-3 py-2 text-brand-text-soft">{{ run.filename || '—' }}</td>
                        <td :data-label="'Summary'" class="px-3 py-2 text-brand-text">
                            {{ formatRunSummary(run) }}
                        </td>
                        <td :data-label="'By'" class="px-3 py-2 text-brand-text-soft">{{ run.user_name || '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
