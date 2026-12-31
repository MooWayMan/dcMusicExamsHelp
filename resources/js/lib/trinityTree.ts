// resources/js/lib/trinityTree.ts
//
// Turns the Trinity Team list into the tree drawn above it, from each
// person's "Reports to".

import type { TrinityPerson } from '@/types/trinityTeam'

export interface TrinityBranch {
  person: TrinityPerson
  under: TrinityBranch[]
}

/** People who can be on the tree: not someone who has left, and not a shared inbox. */
export const onTree = (person: TrinityPerson) => person.status === 'current' || person.status === 'check'

/** Everyone below this person, however far down. */
export function everyoneUnder(id: number, people: TrinityPerson[]): Set<number> {
  const found = new Set<number>()
  const look = (manager: number) => {
    for (const p of people) {
      if (p.reports_to_id === manager && !found.has(p.id)) {
        found.add(p.id)
        look(p.id)
      }
    }
  }

  look(id)

  return found
}

/**
 * The trees, biggest first, and whoever has no line to anyone yet. Someone
 * whose manager has left goes to the top until they are given a new one.
 */
export function trinityTree(people: TrinityPerson[]): { trees: TrinityBranch[]; unplaced: TrinityPerson[] } {
  const shown = people.filter(onTree)
  const ids = new Set(shown.map((p) => p.id))
  const branch = (person: TrinityPerson): TrinityBranch => ({
    person,
    under: shown.filter((p) => p.reports_to_id === person.id).map(branch),
  })
  const tops = shown.filter((p) => p.reports_to_id === null || !ids.has(p.reports_to_id)).map(branch)

  return {
    trees: tops
      .filter((t) => t.under.length)
      .sort((a, b) => everyoneUnder(b.person.id, shown).size - everyoneUnder(a.person.id, shown).size),
    unplaced: tops.filter((t) => !t.under.length).map((t) => t.person),
  }
}
