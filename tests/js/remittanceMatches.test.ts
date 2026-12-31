// tests/js/remittanceMatches.test.ts
import assert from 'node:assert/strict'
import { test } from 'node:test'
import { differencePence, pupilCount, suggestedMatches, toggled, unanswered } from '@/lib/remittanceMatches'
import type { RemittanceSession } from '@/types/reconciliation'

const line = (key: number, amount: number, ids: number[], paid = false) => ({
  key, booking_number: `1-${key}`, booked_on: null, amount, already_paid: paid, entry_ids: ids, certainty: 'sure' as const,
})
const session: RemittanceSession = {
  order_number: '1-1', order_id: 1,
  lines: [line(0, 19.04, [1]), line(3, 17.08, []), line(4, 9, [9], true)],
  pupils: [{ id: 1, name: 'A', exam: '', commission: 19.04, paid: false }, { id: 2, name: 'B', exam: '', commission: 17.08, paid: false }],
}

test('starts from the suggestions, without lines already paid', () => {
  const matches = suggestedMatches([session])
  assert.deepEqual(matches, { 0: [1], 3: [] })
  assert.equal(unanswered(matches), 1)
  assert.equal(pupilCount(matches), 1)
})

test('ticking a pupil takes them off any other booking', () => {
  assert.deepEqual(toggled({ 0: [1], 3: [] }, 3, 1, true), { 0: [], 3: [1] })
  assert.deepEqual(toggled({ 0: [1], 3: [2] }, 3, 2, false), { 0: [1], 3: [] })
})

test('says how far the chosen pupils are from what Trinity paid', () => {
  assert.equal(differencePence(session.lines[0], session, [1]), 0)
  assert.equal(differencePence(session.lines[0], session, [1, 2]), 1708)
})
