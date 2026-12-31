// resources/js/types/reconciliation.ts
// A Rock & Pop session on a Trinity remittance, as
// App\Services\RemittanceReconciler previews it. Money is pounds.

export interface SessionLine {
  key: number
  booking_number: string
  booked_on: string | null
  amount: number
  already_paid: boolean
  entry_ids: number[]
  certainty: 'sure' | 'check' | 'choose'
}

export interface SessionPupil {
  id: number
  name: string
  exam: string
  commission: number
  paid: boolean
}

export interface RemittanceSession {
  order_number: string
  order_id: number
  lines: SessionLine[]
  pupils: SessionPupil[]
}

// The pupils agreed for each booking line, by line key.
export type SessionMatches = Record<number, number[]>
