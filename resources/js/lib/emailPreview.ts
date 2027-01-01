// resources/js/lib/emailPreview.ts

/** The email for showing in admin, with its links set to open a new tab. The email that is sent doesn't have this. */
export function previewHtml(html: string): string {
  return html.replace('<head>', '<head><base target="_blank">')
}
