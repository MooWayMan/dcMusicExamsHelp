// resources/js/lib/musicServices.ts

// The places to hear a recording, in the order the popup offers them. YouTube is
// last on purpose: from 26 May 2027 under-16s in the UK are due to lose their
// YouTube accounts, while music services are left alone.

export interface MusicLink {
  name: string
  url: string
}

const SERVICES = [
  { key: 'spotify_url', name: 'Spotify' },
  { key: 'apple_url', name: 'Apple Music' },
  { key: 'amazon_url', name: 'Amazon Music' },
] as const

export type MusicAddresses = Partial<Record<(typeof SERVICES)[number]['key'], string | null>>

/** Only the services there is a link for, so there are never any dead buttons. */
export function musicLinks(addresses: MusicAddresses): MusicLink[] {
  return SERVICES.flatMap(({ key, name }) => {
    const url = addresses[key]

    return url ? [{ name, url }] : []
  })
}
