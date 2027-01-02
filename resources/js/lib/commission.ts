// resources/js/lib/commission.ts
//
// The sums behind the /teacher-commission calculator. Worked in whole pence:
// pounds times a percentage is already pence, so nothing is lost to rounding.
// The percentages come from config/commission.php, the fees from data/examFees.

import type { GradeFee } from '@/data/examFees'
import type { CommissionTerms, FaceToFaceRate } from '@/types/commission'

export function commissionPence(feePounds: number, percent: number): number {
  return Math.round(feePounds * percent)
}

export function formatPence(pence: number): string {
  return `${pence < 0 ? '-' : ''}£${(Math.abs(pence) / 100).toFixed(2)}`
}

// counts[i] is how many pupils at rows[i]'s grade.
export function totalCommissionPence(rows: GradeFee[], counts: number[], percent: number): number {
  return rows.reduce((sum, row, i) => sum + commissionPence(row.fee, percent) * (counts[i] ?? 0), 0)
}

// "£6 to £15": lowest and highest grade, rounded down so it never overstates.
export function perPupilRange(rows: GradeFee[], percent: number): string {
  const pounds = rows.map((row) => Math.floor(commissionPence(row.fee, percent) / 100))
  return `£${Math.min(...pounds)} to £${Math.max(...pounds)}`
}

const pupilBand = (rate: FaceToFaceRate) => (rate.to ? `${rate.from} to ${rate.to}` : `${rate.from} or more`)

// The mix-up teachers are most likely to make, with the smallest group that earns.
export function separateSessionsExample(faceToFace: FaceToFaceRate[]): string {
  const smallest = faceToFace[0].from
  const others = smallest - 2

  return `For example, ${others} Rock & Pop ${others === 1 ? 'pupil' : 'pupils'} and 2 Classical & Jazz pupils don’t add up to ${smallest}.`
}

// What someone should know before they agree, shown above the join form's tick
// box. A short version of the rules, never a replacement for them.
export function mainPoints(terms: CommissionTerms): string[] {
  const rates = terms.faceToFace.map((rate) => `${rate.percent}% for ${pupilBand(rate)} pupils in one session`)

  return [
    'Join before the exam is booked, and type 120 as the referral code every time you book a digital exam. It can’t be added afterwards.',
    `Digital practical grades and diplomas earn ${terms.digitalPercent}% of the exam fee, from your first pupil.`,
    `Face-to-face exams earn ${rates.join(', or ')}. Fewer than ${terms.faceToFace[0].from} earns nothing.`,
    `Classical & Jazz and Rock & Pop are counted separately. ${separateSessionsExample(terms.faceToFace)}`,
    `Only exams dated in ${terms.year} count.`,
    `I pay once a month, when you have £${terms.minimumPayment / 100} or more to come.`,
  ]
}
