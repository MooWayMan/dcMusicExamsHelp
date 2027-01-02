// resources/js/lib/instrumentIcons.ts

import { createLucideIcon, Drum, Guitar, MicVocal, Piano } from 'lucide-vue-next'
import type { Component } from 'vue'
import { instrumentFamily } from '@/lib/instruments'
import type { InstrumentFamily } from '@/lib/instruments'

// Lucide has no orchestral instruments, so these six are our own drawings, made
// its way: 24 by 24, outlines only.
const draw = (name: string, lines: string[]) => createLucideIcon(name, lines.map((d, index) => ['path', { d, key: `${name}-${index}` }]))

export const Brass = draw('BrassIcon', [
  'M2 8v4', 'M2 10h13', 'M15 10c3 0 5-1.5 7-5v10c-2-3.5-4-5-7-5', 'M6 10v4a3 3 0 0 0 3 3h5a3 3 0 0 0 3-3v-3.7', 'M8.5 10V5', 'M12 10V5',
])
export const Woodwind = draw('WoodwindIcon', [
  'm5.5 15.5 12-12a1.4 1.4 0 0 1 2 0l1 1a1.4 1.4 0 0 1 0 2l-12 12', 'm5.5 15.5-3 1.5 4.5 4.5 1.5-3z', 'M10.5 13.5h.01', 'M13.5 10.5h.01', 'M16.5 7.5h.01',
])
export const Saxophone = draw('SaxophoneIcon', [
  'M3 5.5 5 3h3.5c1.2 0 2 .8 2.2 2l1.8 11a2 2 0 0 0 4 0v-3L14 10h8l-2 3v3a5.5 5.5 0 0 1-10.9 1L7.3 6.5H5', 'M9.5 10.5H12', 'M10.2 14h2',
])
export const Strings = draw('StringsIcon', [
  'm13.5 10.5 7-7', 'm19 2 3 3',
  'M12.5 8.5c-1.5-1.5-4-1.4-5.2.2-.9 1.2-.5 2.3-1.6 2.9-1 .5-2 .6-2.8 1.5-1.7 1.9-1.3 4.7.5 6.5s4.6 2.2 6.5.5c.9-.8 1-1.8 1.5-2.8.6-1.1 1.7-.7 2.9-1.6 1.6-1.2 1.7-3.7.2-5.2z',
  'm7 15 2 2', 'M13.5 22 22 13.5',
])
export const Harp = draw('HarpIcon', [
  'M6 2v20', 'M4 22h5', 'M6 3c2 3.5 4.5 3.5 7 2s5-1 6 1.5c.6 1.5 0 3-1 4L7 22', 'M10 6v12', 'M14 5v8.5',
])
export const Organ = draw('OrganIcon', [
  'M3 16h18v5H3z', 'M4.5 16V9', 'M8.25 16V6', 'M12 16V3', 'M15.75 16V6', 'M19.5 16V9',
])

const FAMILY_ICONS: Record<InstrumentFamily, Component> = {
  piano: Piano,
  organ: Organ,
  guitar: Guitar,
  harp: Harp,
  strings: Strings,
  woodwind: Woodwind,
  saxophone: Saxophone,
  brass: Brass,
  percussion: Drum,
  voice: MicVocal,
}

/** The icon for the instrument named first, or `fallback` if none is. */
export function instrumentIcon(words: string, fallback: Component): Component {
  const family = instrumentFamily(words)

  return family ? FAMILY_ICONS[family] : fallback
}
