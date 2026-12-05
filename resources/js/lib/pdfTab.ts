// resources/js/lib/pdfTab.ts

// Opens a PDF that has to be built first (a POST, so no plain link will do) in
// a new tab. The tab is opened straight away, while the click still counts as
// the person's own, because a tab opened after the wait is blocked as a pop-up.
// It is pointed at the PDF once it arrives; if the build gives nothing back or
// fails, the empty tab is closed and the error is left to the caller.
// The ONE place this is done: a guard test fails if a second copy appears
// (tests/Feature/Admin/PaymentDocumentTest.php).

export async function openPdfInNewTab(build: () => Promise<Blob | null>): Promise<void> {
    const tab = window.open('', '_blank')

    try {
        const blob = await build()
        if (!blob) {
            tab?.close()
            return
        }

        const url = URL.createObjectURL(blob)
        if (tab) {
            tab.location.href = url
        } else {
            window.location.href = url
        }
        setTimeout(() => URL.revokeObjectURL(url), 60000)
    } catch (err) {
        tab?.close()
        throw err
    }
}
