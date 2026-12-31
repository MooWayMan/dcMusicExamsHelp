// resources/js/lib/remittanceMatches.ts
//
// Which pupils each Rock & Pop booking on a remittance pays for, while Paul
// is looking at the preview. The server suggests, he can change it, and what
// is on screen is what gets sent.

import type { RemittanceSession, SessionLine, SessionMatches } from '@/types/reconciliation'

export function linesToPay(sessions: RemittanceSession[]): SessionLine[] {
  return sessions.flatMap((s) => s.lines).filter((l) => !l.already_paid)
}

export function suggestedMatches(sessions: RemittanceSession[]): SessionMatches {
  return Object.fromEntries(linesToPay(sessions).map((l) => [l.key, [...l.entry_ids]]))
}

// Tick or untick a pupil. A pupil belongs to one booking, so ticking them
// takes them off any other.
export function toggled(matches: SessionMatches, key: number, id: number, on: boolean): SessionMatches {
  return Object.fromEntries(
    Object.entries(matches).map(([k, ids]) => {
      const others = ids.filter((i) => i !== id)
      return [k, on && Number(k) === key ? [...others, id] : others]
    }),
  )
}

export function unanswered(matches: SessionMatches): number {
  return Object.values(matches).filter((ids) => ids.length === 0).length
}

export function pupilCount(matches: SessionMatches): number {
  return Object.values(matches).reduce((n, ids) => n + ids.length, 0)
}

// What the ticked pupils' commission comes to, less what Trinity paid, in
// pence. Not zero is allowed: half a fee on a re-entry permit, say.
export function differencePence(line: SessionLine, session: RemittanceSession, ids: number[]): number {
  const expected = session.pupils.filter((p) => ids.includes(p.id)).reduce((sum, p) => sum + Math.round(p.commission * 100), 0)
  return expected - Math.round(line.amount * 100)
}
