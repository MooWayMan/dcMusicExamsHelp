// resources/js/lib/pdfPages.ts

// Reading a scanned report PDF a page at a time. Every Trinity Examination
// Report is one page per candidate. Each page is uploaded on its own, the
// server answers at once with a ticket and reads the page after that reply has
// gone, and the page asks about the ticket until the answer is ready. Holding
// a request open for the reading ran past Laravel Cloud's time limit (504),
// even for one page. No queue worker is needed, on purpose: the worker was
// removed in October 2026 because it kept the database awake all month.
// The ONE place a PDF is split in the browser: a guard test fails if pdf-lib
// is imported anywhere else (tests/Feature/Admin/ResultsScanPagesTest.php).

import { PDFDocument } from 'pdf-lib'

export async function splitPdfPages(bytes: ArrayBuffer | Uint8Array): Promise<Uint8Array[]> {
    const source = await PDFDocument.load(bytes, { ignoreEncryption: true })
    const pages: Uint8Array[] = []

    for (let i = 0; i < source.getPageCount(); i++) {
        const single = await PDFDocument.create()
        const [page] = await single.copyPages(source, [i])
        single.addPage(page)
        pages.push(await single.save())
    }

    return pages
}

export interface PageFailure {
    page: number
    message: string
}

export interface PagesRead<T> {
    rows: T[]
    failed: PageFailure[]
}

// Reads each page in turn, one request at a time, so the server is never
// asked for more than one page at once. A page that fails is noted and the
// rest still come back. Page numbers are counted from 1, as the PDF shows them.
export async function readPageByPage<T>(
    pages: Uint8Array[],
    readOne: (page: Uint8Array, pageNumber: number) => Promise<T[]>,
    onProgress: (pageNumber: number, total: number) => void = () => {},
    pageNumbers: number[] = pages.map((_, i) => i + 1),
): Promise<PagesRead<T>> {
    const rows: T[] = []
    const failed: PageFailure[] = []

    for (const n of pageNumbers) {
        onProgress(n, pages.length)
        try {
            rows.push(...(await readOne(pages[n - 1], n)))
        } catch (err) {
            failed.push({ page: n, message: err instanceof Error ? err.message : String(err) })
        }
    }

    return { rows, failed }
}

export function failedPagesMessage(failed: PageFailure[]): string | null {
    if (failed.length === 0) return null
    const list = failed.map((f) => f.page)
    const which = list.length === 1
        ? `Page ${list[0]}`
        : `Pages ${list.slice(0, -1).join(', ')} and ${list[list.length - 1]}`
    const verb = list.length === 1 ? 'was' : 'were'
    const reasons = [...new Set(failed.map((f) => f.message))].join(' ')

    return `${which} ${verb} not read. ${reasons}`
}

export type ReadingStatus<T> =
    | { status: 'reading' }
    | { status: 'done'; candidates: T[] }
    | { status: 'failed'; error: string }

// Asks about a ticket every few seconds until the page has been read. Gives
// up after a few minutes so a reading that never finishes still ends with a
// message instead of a spinner.
export async function waitForReading<T>(
    ask: () => Promise<ReadingStatus<T>>,
    { everyMs = 3000, giveUpMs = 5 * 60 * 1000 }: { everyMs?: number; giveUpMs?: number } = {},
): Promise<T[]> {
    const started = Date.now()

    for (;;) {
        await new Promise((resolve) => setTimeout(resolve, everyMs))
        const reading = await ask()
        if (reading.status === 'done') return reading.candidates
        if (reading.status === 'failed') throw new Error(reading.error)
        if (Date.now() - started >= giveUpMs) throw new Error('It took too long to read.')
    }
}

export function pageErrorMessage(status: number, serverMessage?: string): string {
    if (status === 504) return 'It took too long to read.'
    return serverMessage || `The server answered ${status}.`
}
