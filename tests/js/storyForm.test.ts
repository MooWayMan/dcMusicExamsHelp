// tests/js/storyForm.test.ts
//
// Run by tests/Feature/Admin/SuccessStoriesAdminTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { WRITE_MY_OWN, buttonWordings } from '@/lib/storyForm'

test('wordings already on a card are offered once each, with your own last', () => {
  const labels = buttonWordings(['Visit his website', 'Royal College of Music profile', null, 'Royal College of Music profile']).map((w) => w.label)

  assert.equal(labels.filter((l) => l === 'Visit his website').length, 1)
  assert.equal(labels.filter((l) => l === 'Royal College of Music profile').length, 1)
  assert.equal(buttonWordings([]).at(-1)?.value, WRITE_MY_OWN)
})
