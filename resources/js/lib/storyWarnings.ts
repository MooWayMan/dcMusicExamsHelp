// resources/js/lib/storyWarnings.ts

// What to think twice about on a Success Stories card. Advice, not errors: the
// card can still be saved. Nobody rewrites these cards when someone changes
// job, so the wording has to stay true by itself.

const DATED_WORDS = /\b(still|currently|current|now|nowadays|today|recently|at present|at the moment|this year|last year|next year)\b/gi

export function datedWords(text: string): string[] {
  return [...new Set((text.match(DATED_WORDS) ?? []).map((word) => word.toLowerCase()))]
}

export function isInsecure(link: string): boolean {
  return /^http:\/\//i.test(link.trim())
}

export function storyWarnings(detail: string, link: string): string[] {
  const words = datedWords(detail)
  const warnings: string[] = []

  if (words.length) {
    warnings.push(`This may go out of date: “${words.join('”, “')}”. Try “has played” or a year instead.`)
  }

  if (isInsecure(link)) {
    warnings.push('This website isn’t secure (http, not https), so Chrome will warn people before it opens.')
  }

  return warnings
}
