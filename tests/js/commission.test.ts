// tests/js/commission.test.ts
//
// The commission calculator's sums, on the real 2027 fees. Run by
// tests/Feature/CommissionSchemeTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { FEE_SCHEDULES } from '@/data/examFees'
import { commissionPence, formatPence, mainPoints, perPupilRange, totalCommissionPence } from '@/lib/commission'

const digital = FEE_SCHEDULES.find((s) => s.year === 2027)!.digital

test('each 2027 digital grade at 12%', () => {
  assert.deepEqual(
    digital.map((row) => formatPence(commissionPence(row.fee, 12))),
    ['£6.12', '£6.84', '£7.56', '£8.40', '£9.60', '£10.92', '£12.12', '£13.44', '£15.00'],
  )
})

test('money taken back keeps its minus sign in front', () => {
  assert.equal(formatPence(-684), '-£6.84')
})

test('the total is each grade times its pupils', () => {
  assert.equal(totalCommissionPence(digital, [2, 0, 0, 0, 0, 0, 0, 0, 1], 12), 2724)
  assert.equal(totalCommissionPence(digital, [], 12), 0)
})

test('the range the adverts quote', () => {
  assert.equal(perPupilRange(digital, 12), '£6 to £15')
})

test('the main points above the tick box follow the figures they are given', () => {
  const points = mainPoints({
    year: 2030,
    digitalPercent: 7,
    faceToFace: [{ from: 3, to: 6, percent: 8 }, { from: 7, to: null, percent: 9 }],
    minimumPayment: 1500,
  }).join(' ')

  assert.match(points, /type 120 as the referral code/)
  assert.match(points, /earn 7% of the exam fee/)
  assert.match(points, /8% for 3 to 6 pupils in one session, or 9% for 7 or more pupils in one session\. Fewer than 3 earns nothing/)
  assert.match(points, /counted separately\. For example, 1 Rock & Pop pupils? and 2 Classical & Jazz pupils don’t add up to 3\./)
  assert.match(points, /dated in 2030/)
  assert.match(points, /£15 or more/)
})
