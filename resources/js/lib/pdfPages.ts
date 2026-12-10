// resources/js/lib/pdfPages.ts

// Reading a scanned report PDF a page at a time. Every Trinity Examination
// Report is one page per candidate, and the server reads one page well inside
// Laravel Cloud's time limit, where a whole batch in one request was cut off
// with a 504. No queue worker is needed for this, on purpose: the worker was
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

export function pageErrorMessage(status: number, serverMessage?: string): string {
    if (status === 504) return 'It took too long to read.'
    return serverMessage || `The server answered ${status}.`
}
