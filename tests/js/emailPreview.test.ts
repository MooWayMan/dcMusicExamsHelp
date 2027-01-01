// tests/js/emailPreview.test.ts

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { previewHtml } from '@/lib/emailPreview'

test('links in the preview open a new tab, and the email that is sent is not changed', () => {
  const email = readFileSync('resources/views/group-email/html.blade.php', 'utf8')

  assert.ok(previewHtml(email).includes('<head><base target="_blank">'))
  assert.ok(!email.includes('<base'))
})

test('pressing an email address does not open an empty tab', () => {
  const html = previewHtml('<head></head><a style="color:red" href="mailto:a@b.c">a@b.c</a><a href="https://musicexams.help">Site</a>')

  assert.ok(html.includes('<a target="_self" style="color:red" href="mailto:a@b.c">'))
  assert.ok(html.includes('<a href="https://musicexams.help">'))
})

test('the preview frame uses it and is allowed to open a tab', () => {
  const frame = readFileSync('resources/js/components/groupEmails/EmailPreview.vue', 'utf8')

  assert.match(frame, /:srcdoc="previewHtml\(html\)"/)
  assert.match(frame, /sandbox="[^"]*allow-popups /)
})
