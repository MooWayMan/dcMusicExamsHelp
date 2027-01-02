// tests/js/storyWarnings.test.ts
//
// Run by tests/Feature/Admin/SuccessStoriesAdminTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { datedWords, isInsecure, storyWarnings } from '@/lib/storyWarnings'

test('words that go out of date are found once each, whatever their case', () => {
  assert.deepEqual(datedWords('Currently plays in York, and still teaches. Still tours now.'), ['currently', 'still', 'now'])
})

test('lasting wording, and words that only contain a dated one, are left alone', () => {
  assert.deepEqual(datedWords('Joined the Hallé in 1993. Known for snow songs and distilled Bach.'), [])
})

test('only http links are called insecure', () => {
  assert.equal(isInsecure('http://iantracey.com'), true)
  assert.equal(isInsecure('https://example.com'), false)
  assert.equal(isInsecure(''), false)
})

test('a card with nothing wrong has no warnings', () => {
  assert.deepEqual(storyWarnings('Has played with many orchestras.', 'https://example.com'), [])
  assert.equal(storyWarnings('Is currently touring.', 'http://example.com').length, 2)
})
