// resources/js/lib/commission.ts
//
// The sums behind the /teacher-commission calculator. Worked in whole pence:
// pounds times a percentage is already pence, so nothing is lost to rounding.
// The percentages come from config/commission.php, the fees from data/examFees.

import type { GradeFee } from '@/data/examFees'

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
