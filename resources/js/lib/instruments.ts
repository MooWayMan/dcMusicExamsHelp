// resources/js/lib/instruments.ts

// Which family an instrument belongs to, from the words Paul types on a card
// ("Clarinet and saxophone", "Voice (tenor)"). The one named first decides it.
// The picture for each family is in lib/instrumentIcons.ts.

export type InstrumentFamily =
  | 'piano' | 'organ' | 'guitar' | 'harp' | 'strings' | 'woodwind' | 'saxophone' | 'brass' | 'percussion' | 'voice'

const FAMILIES: [InstrumentFamily, RegExp][] = [
  ['piano', /piano|harpsichord|keyboard/i],
  ['organ', /\borgan\b/i],
  ['guitar', /guitar|ukulele/i],
  ['harp', /\bharp\b/i],
  ['strings', /violin|viola|cello|double bass|strings/i],
  ['saxophone', /\bsax/i],
  ['woodwind', /flute|piccolo|oboe|clarinet|bassoon|recorder|woodwind/i],
  ['brass', /trumpet|cornet|\bhorn\b|trombone|euphonium|tuba|brass/i],
  ['percussion', /drum|percussion|timpani|xylophone/i],
  ['voice', /voice|vocal|sing|soprano/i],
]

export function instrumentFamily(words: string): InstrumentFamily | null {
  const named = FAMILIES.map(([family, pattern]) => ({ family, at: words.search(pattern) })).filter(({ at }) => at >= 0)

  return named.sort((a, b) => a.at - b.at)[0]?.family ?? null
}
