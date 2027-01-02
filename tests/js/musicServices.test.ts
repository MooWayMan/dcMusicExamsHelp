// tests/js/musicServices.test.ts
//
// Run by tests/Feature/SuccessStoriesTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { musicLinks } from '@/lib/musicServices'

test('only the services with a link are offered, always in the same order', () => {
  assert.deepEqual(
    musicLinks({ amazon_url: 'https://music.amazon.co.uk/a', apple_url: null, spotify_url: 'https://open.spotify.com/b' }),
    [
      { name: 'Spotify', url: 'https://open.spotify.com/b' },
      { name: 'Amazon Music', url: 'https://music.amazon.co.uk/a' },
    ],
  )
  assert.deepEqual(musicLinks({}), [])
})
