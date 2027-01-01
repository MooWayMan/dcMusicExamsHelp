// resources/js/lib/emailPreview.ts

/**
 * The email for showing in admin, with its links set to open a new tab. Email
 * addresses don't: that only leaves an empty tab behind. The email that is sent
 * doesn't have any of this.
 */
export function previewHtml(html: string): string {
  return html
    .replace('<head>', '<head><base target="_blank">')
    .replace(/<a (?=[^>]*href="mailto:)/g, '<a target="_self" ')
}
