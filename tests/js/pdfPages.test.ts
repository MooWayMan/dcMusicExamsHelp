// tests/js/pdfPages.test.ts
//
// Splitting a scanned report PDF into single pages and reading them one at a
// time. Run by tests/Feature/Admin/ResultsScanPagesTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { PDFDocument } from 'pdf-lib'
import { splitPdfPages, readPageByPage, waitForReading, failedPagesMessage, pageErrorMessage, type ReadingStatus } from '@/lib/pdfPages'

async function pdfWithPages(count: number): Promise<Uint8Array> {
    const doc = await PDFDocument.create()
    for (let i = 0; i < count; i++) doc.addPage([595 + i, 842])
    return doc.save()
}

test('a three-page scan becomes three one-page PDFs, in order', async () => {
    const pages = await splitPdfPages(await pdfWithPages(3))

    assert.equal(pages.length, 3)
    for (const [i, bytes] of pages.entries()) {
        const one = await PDFDocument.load(bytes)
        assert.equal(one.getPageCount(), 1)
        assert.equal(Math.round(one.getPage(0).getWidth()), 595 + i)
    }
})

test('each page is read on its own and a failed page does not lose the others', async () => {
    const pages = await splitPdfPages(await pdfWithPages(3))
    const asked: number[] = []

    const { rows, failed } = await readPageByPage(pages, async (_page, n) => {
        asked.push(n)
        if (n === 2) throw new Error(pageErrorMessage(504))
        return [`candidate on page ${n}`]
    })

    assert.deepEqual(asked, [1, 2, 3])
    assert.deepEqual(rows, ['candidate on page 1', 'candidate on page 3'])
    assert.deepEqual(failed, [{ page: 2, message: 'It took too long to read.' }])
})

test('reading again asks only for the pages that failed', async () => {
    const pages = await splitPdfPages(await pdfWithPages(4))
    const asked: number[] = []

    const { rows } = await readPageByPage(pages, async (_page, n) => {
        asked.push(n)
        return [n]
    }, () => {}, [2, 4])

    assert.deepEqual(asked, [2, 4])
    assert.deepEqual(rows, [2, 4])
})

test('progress counts pages from 1 out of the whole scan', async () => {
    const pages = await splitPdfPages(await pdfWithPages(2))
    const seen: string[] = []

    await readPageByPage(pages, async () => [], (n, total) => seen.push(`${n} of ${total}`))

    assert.deepEqual(seen, ['1 of 2', '2 of 2'])
})

test('the message names the pages that were not read', () => {
    assert.equal(failedPagesMessage([]), null)
    assert.equal(failedPagesMessage([{ page: 2, message: 'It took too long to read.' }]), 'Page 2 was not read. It took too long to read.')
    assert.equal(
        failedPagesMessage([
            { page: 1, message: 'It took too long to read.' },
            { page: 3, message: 'It took too long to read.' },
            { page: 5, message: 'The server answered 500.' },
        ]),
        'Pages 1, 3 and 5 were not read. It took too long to read. The server answered 500.',
    )
})

test('a timeout says so plainly; anything else keeps the server reason', () => {
    assert.equal(pageErrorMessage(504), 'It took too long to read.')
    assert.equal(pageErrorMessage(422, 'The transcription came back empty.'), 'The transcription came back empty.')
    assert.equal(pageErrorMessage(500), 'The server answered 500.')
})

test('the ticket is asked about until the page has been read', async () => {
    const answers: ReadingStatus<string>[] = [
        { status: 'reading' },
        { status: 'reading' },
        { status: 'done', candidates: ['Holly May Barry'] },
    ]
    let asked = 0

    const rows = await waitForReading(async () => answers[asked++], { everyMs: 1 })

    assert.equal(asked, 3)
    assert.deepEqual(rows, ['Holly May Barry'])
})

test('a failed reading brings back its reason', async () => {
    await assert.rejects(
        waitForReading(async () => ({ status: 'failed', error: 'It took too long to read.' }), { everyMs: 1 }),
        { message: 'It took too long to read.' },
    )
})

test('a reading that never finishes gives up with a message', async () => {
    await assert.rejects(
        waitForReading(async () => ({ status: 'reading' }), { everyMs: 1, giveUpMs: 20 }),
        { message: 'It took too long to read.' },
    )
})
