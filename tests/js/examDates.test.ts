// tests/js/examDates.test.ts
//
// The face-to-face exam days, loaded for real. Run by
// tests/Feature/ExamFeesTest.php inside the gate.

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { EXAM_VENUES, examDatesYears, upcomingVenues, type ExamVenue } from '@/data/examDates'
import { addDaysIso, formatShortDay } from '@/data/examFees'

const at = (iso: string) => {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y, m - 1, d, 12)
}

test('the weekday is worked out from the date', () => {
  assert.equal(formatShortDay('2027-03-04'), 'Thu 4 Mar 2027')
  assert.equal(formatShortDay('2027-07-10'), 'Sat 10 Jul 2027')
  assert.equal(formatShortDay('2027-12-03'), 'Fri 3 Dec 2027')
})

test('Classical & Jazz is on a Thursday or Friday and Rock & Pop on a Saturday', () => {
  for (const venue of EXAM_VENUES) {
    for (const day of venue.days) {
      const weekday = formatShortDay(day.date).slice(0, 3)
      const allowed = day.exam === 'Rock & Pop' ? ['Sat'] : ['Thu', 'Fri']
      assert.ok(allowed.includes(weekday), `${venue.name}: ${day.exam} on ${formatShortDay(day.date)}`)
    }
  }
})

const days = (venues: ReturnType<typeof upcomingVenues>) => venues.map((v) => v.sessions.flatMap((x) => x.days).length)

test('a day comes off the page the day after it', () => {
  const sample: ExamVenue[] = [
    { name: 'A', area: 'x', days: [{ exam: 'Classical & Jazz', date: '2027-03-04' }, { exam: 'Classical & Jazz', date: '2027-07-08' }] },
    { name: 'B', area: 'y', days: [{ exam: 'Classical & Jazz', date: '2027-03-05' }] },
  ]

  assert.deepEqual(days(upcomingVenues(at('2027-03-04'), sample)), [2, 1])
  assert.deepEqual(upcomingVenues(at('2027-03-05'), sample).map((v) => v.name), ['A', 'B'])
  assert.deepEqual(upcomingVenues(at('2027-03-06'), sample).map((v) => v.name), ['A'])
  assert.deepEqual(upcomingVenues(at('2027-07-09'), sample), [])
})

test('each venue is split into its sessions, one per month, in date order', () => {
  const [liverpool, wirral] = upcomingVenues(at('2026-12-05'))

  assert.deepEqual(liverpool.sessions.map((x) => x.label), ['March 2027', 'July 2027', 'December 2027'])
  assert.deepEqual(liverpool.sessions.map((x) => x.days.map((d) => d.exam)), [
    ['Classical & Jazz', 'Rock & Pop'],
    ['Classical & Jazz', 'Rock & Pop'],
    ['Classical & Jazz', 'Rock & Pop'],
  ])
  assert.deepEqual(wirral.sessions.map((x) => x.label), ['March 2027', 'July 2027', 'December 2027'])
  assert.deepEqual(wirral.sessions.map((x) => x.days.length), [1, 1, 1])
})

test('Trinity closes four weeks before the exam and Book By is a week before that', () => {
  const [liverpool, wirral] = upcomingVenues(at('2026-12-05'))

  assert.deepEqual(liverpool.sessions[0].days, [
    { exam: 'Classical & Jazz', day: 'Thu 4 Mar', bookBy: 'Thu 28 Jan', closes: 'Thu 4 Feb' },
    { exam: 'Rock & Pop', day: 'Sat 6 Mar', bookBy: 'Sat 30 Jan', closes: 'Sat 6 Feb' },
  ])
  assert.deepEqual(wirral.sessions[0].days[0], { exam: 'Classical & Jazz', day: 'Fri 5 Mar', bookBy: 'Fri 29 Jan', closes: 'Fri 5 Feb' })
})

test('a closing date Trinity has published wins, and Book By follows it', () => {
  const sample: ExamVenue[] = [
    { name: 'A', area: 'x', days: [{ exam: 'Rock & Pop', date: '2027-03-06', closes: '2027-02-01' }] },
  ]
  const [row] = upcomingVenues(at('2027-01-01'), sample)[0].sessions[0].days

  assert.equal(row.closes, 'Mon 1 Feb')
  assert.equal(row.bookBy, 'Mon 25 Jan')
})

test('day sums cross month and year ends', () => {
  assert.equal(addDaysIso('2027-03-01', -1), '2027-02-28')
  assert.equal(addDaysIso('2027-01-04', -7), '2026-12-28')
})

test('the heading names the years still to come', () => {
  assert.equal(examDatesYears(at('2026-12-05')), '2027')
  assert.equal(examDatesYears(at('2028-01-01')), '')
})

test('every 2027 session is on the page today', () => {
  assert.deepEqual(days(upcomingVenues(at('2026-12-05'))), [6, 3])
})

test('Learn Music says up front about its steps and stairs, and Wirral says it has none', () => {
  const [liverpool, wirral] = upcomingVenues(at('2026-12-05'))

  assert.match(liverpool.access ?? '', /steps at the entrance/)
  assert.match(liverpool.access ?? '', /second floor/)
  assert.match(liverpool.access ?? '', /musicexams@musicexams\.help/)
  assert.match(wirral.access ?? '', /no steps or stairs/)
})
