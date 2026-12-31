// resources/js/types/commission.ts
// Commission figures, as App\Services\CommissionLedger works them out and
// CommissionMemberController / DashboardController send them. Money is pence.

export interface FaceToFaceRate {
  from: number
  to: number | null
  percent: number
}

export interface CommissionRulesBlock {
  lead?: string
  text?: string
  list?: string[]
  /** Words inside `text` that are a link on the site; the email keeps them as plain text. */
  link?: { words: string; href: string }
}

export interface CommissionRules {
  version: number
  date: string
  sections: { title: string; blocks: CommissionRulesBlock[] }[]
}

/** What the scheme pays, from config/commission.php. */
export interface CommissionTerms {
  year: number
  digitalPercent: number
  faceToFace: FaceToFaceRate[]
  /** In pence. */
  minimumPayment: number
}

export type CommissionState = 'check' | 'waiting' | 'confirmed' | 'paid' | 'too_few' | 'not_counted'

export interface CommissionExam {
  id: number
  candidate: string
  exam: string
  type: string
  percent: number
  exam_date: string
  pence: number
  state: CommissionState
  note: string
}

export interface CommissionSummary {
  year: number
  minimum: number
  due: number
  waiting: number
  paid: number
  rows: CommissionExam[]
}

export interface CommissionToPay {
  key: string
  name: string
  email: string
  due: number
  first_payment: boolean
  exams: { id: number; candidate: string; exam: string; exam_date: string | null; due: number }[]
}

export interface CommissionToCheck {
  id: number
  candidate: string
  exam: string
  exam_date: string
  member: string
  why: string
  can_count: boolean
}

export interface CommissionPaidRow {
  id: number
  name: string
  paid_on: string
  total: number
}

export interface CommissionMemberRow {
  id: number
  name: string
  email: string
  joining_as: string
  pupils: string
  joined: string
  rules: string
  source: string
  new_to_120: string
}
