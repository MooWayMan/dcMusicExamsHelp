// resources/js/types/trinityTeam.ts

import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'

export interface TrinityPerson {
  id: number
  name: string
  job_title: string | null
  ask_about: string | null
  email: string | null
  phone: string | null
  status: string
  notes: string | null
  reports_to_id: number | null
  /** For reading, e.g. "9 Dec 2026". */
  last_heard: string | null
  /** For the date box, e.g. "2026-12-09". */
  last_heard_on: string | null
}

export type TrinityStatus = SelectOption<string>
