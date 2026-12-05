// resources/js/lib/pdfTab.ts

// Opens a PDF that has to be built first (a POST, so no plain link will do) in
// a new tab. The tab is opened straight away, while the click still counts as
// the person's own, because a tab opened after the wait is blocked as a pop-up.
// It is pointed at the PDF once it is ready; if the build gives nothing back or
// fails, the empty tab is closed and the error is left to the caller.
// The ONE place this is done: a guard test fails if a second copy appears
// (tests/Feature/Admin/PaymentDocumentTest.php).

// The server hands back an address. The best way: the tab keeps the PDF's own
// file name when it is downloaded.
export async function openInNewTab(address: () => Promise<string | null>): Promise<void> {
    const tab = window.open('', '_blank')

    try {
        const url = await address()
        if (!url) {
            tab?.close()
            return
        }

        if (tab) {
            tab.location.href = url
        } else {
            window.location.href = url
        }
    } catch (err) {
        tab?.close()
        throw err
    }
}

// The server hands back the PDF itself. Downloaded from the tab it gets a
// random name, because the browser only has it in memory.
export async function openPdfInNewTab(build: () => Promise<Blob | null>): Promise<void> {
    await openInNewTab(async () => {
        const blob = await build()
        if (!blob) return null

        const url = URL.createObjectURL(blob)
        setTimeout(() => URL.revokeObjectURL(url), 60000)

        return url
    })
}
