// tests/js/trinityTree.test.ts

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { everyoneUnder, trinityTree } from '@/lib/trinityTree'
import type { TrinityPerson } from '@/types/trinityTeam'

const person = (id: number, reports_to_id: number | null = null, status = 'current') =>
  ({ id, name: `P${id}`, status, reports_to_id }) as TrinityPerson

test('people sit under who they report to, biggest tree first', () => {
  const { trees, unplaced } = trinityTree([person(8), person(9, 8), person(1), person(2, 1), person(3, 2), person(7)])

  assert.deepEqual(trees.map((t) => t.person.id), [1, 8])
  assert.equal(trees[0].under[0].under[0].person.id, 3)
  assert.deepEqual(unplaced.map((p) => p.id), [7])
})

test('someone who has left and a shared inbox are not on the tree, and nobody disappears with them', () => {
  const { trees, unplaced } = trinityTree([person(1, null, 'left'), person(2, 1), person(3, 2), person(4, 1), person(5, null, 'inbox')])

  assert.deepEqual(trees.map((t) => t.person.id), [2])
  assert.deepEqual(unplaced.map((p) => p.id), [4])
})

test('everyone under someone is found, and a loop does not hang', () => {
  assert.deepEqual([...everyoneUnder(1, [person(1), person(2, 1), person(3, 2), person(4)])], [2, 3])
  assert.equal(everyoneUnder(1, [person(1, 2), person(2, 1)]).size, 2)
})
