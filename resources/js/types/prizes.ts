// resources/js/types/prizes.ts
import type { PrizeWorkflowStep } from '@/components/PrizeWorkflowChecks.vue'

// One row of the admin Prizes list, as App\Services\PrizeLedger::rows() serves it.
export interface PrizeRow {
  id: string
  quarter: number
  year: number
  quarter_label: string
  quarter_order: number
  award_key: string
  prize: string
  winner: string
  amount: number
  amount_label: string
  steps: PrizeWorkflowStep[]
  status: Record<string, boolean>
  stage: string
  stage_label: string
  expires_on: string | null
  expires_label: string
  choice: string | null
}
