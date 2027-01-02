// tests/js/instruments.test.ts
//
// Run by tests/Feature/SuccessStoriesTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { instrumentFamily } from '@/lib/instruments'

test('the instrument named first decides the icon', () => {
  const expected = {
    'Organ, piano and voice': 'organ',
    'Fortepiano': 'piano',
    'Voice (tenor)': 'voice',
    'Tenor horn': 'brass',
    'Harp': 'harp',
    'Harpsichord': 'piano',
    'Clarinet and saxophone': 'woodwind',
    'Saxophone and flute': 'saxophone',
    'Bassoon and recorder': 'woodwind',
    'Bass guitar': 'guitar',
    'Double bass': 'strings',
    'Composer and trumpet': 'brass',
    'Percussion and conducting': 'percussion',
    'Musicologist': null,
  }

  for (const [words, family] of Object.entries(expected)) {
    assert.equal(instrumentFamily(words), family, words)
  }
})
