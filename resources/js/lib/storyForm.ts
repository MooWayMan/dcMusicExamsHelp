// resources/js/lib/storyForm.ts

// What the button on a Success Stories card can say, for the form in admin.

export const WRITE_MY_OWN = 'own'

const USUAL_WORDINGS = [
  'Visit his website',
  'Visit her website',
  'Visit their website',
  'See his profile',
  'See her profile',
  'Read more about him',
  'Read more about her',
]

/** What the button can say: the usual ones, any already used on a card, then your own. */
export function buttonWordings(used: (string | null)[]): { value: string; label: string }[] {
  const others = [...new Set(used.filter((text): text is string => !!text && !USUAL_WORDINGS.includes(text)))].sort()

  return [
    ...[...USUAL_WORDINGS, ...others].map((text) => ({ value: text, label: text })),
    { value: WRITE_MY_OWN, label: 'Write my own' },
  ]
}
