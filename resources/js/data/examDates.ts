// resources/js/data/examDates.ts

// Face-to-face exam days, one list per venue. The Exam Dates tab on /exam-fees
// draws its tables from here and the page subtitle reads the year from here,
// so a date is written once. Each day is a real date: the weekday is worked
// out, never typed, and a day drops off the page once it has passed.
// 2027 sessions set by Paul, 5 Dec 2026: the same weeks as 2026.
// Trinity: "for many of our centres closing dates are four weeks before the
// exam session but can be sooner if that session becomes fully booked". So
// Trinity Closes is worked out as four weeks before the exam day, and Book By
// (Paul's own date, 5 Dec 2026) is a week before that. If Trinity's public
// centre map ever shows a different closing date, set closes on that day.

import { addDaysIso, formatShortDay, isoDay } from '@/data/examFees'

export interface ExamDay {
  exam: string
  date: string
  closes?: string
}

export interface ExamVenue {
  name: string
  area: string
  days: ExamDay[]
}

export interface ExamDayRow {
  exam: string
  day: string
  bookBy: string
  closes: string
}

export interface ExamVenueRows {
  name: string
  area: string
  days: ExamDayRow[]
}

const CLASSICAL = 'Classical & Jazz'
const ROCK_POP = 'Rock & Pop'

export const EXAM_VENUES: ExamVenue[] = [
  {
    name: 'Liverpool — Learn Music',
    area: 'Stoneycroft, L13',
    days: [
      { exam: CLASSICAL, date: '2027-03-04' },
      { exam: ROCK_POP, date: '2027-03-06' },
      { exam: CLASSICAL, date: '2027-07-08' },
      { exam: ROCK_POP, date: '2027-07-10' },
      { exam: CLASSICAL, date: '2027-12-02' },
      { exam: ROCK_POP, date: '2027-12-04' },
    ],
  },
  {
    name: 'Wirral — Wirral School of Music / Tafelmusik',
    area: 'CH43',
    days: [
      { exam: CLASSICAL, date: '2027-03-05' },
      { exam: CLASSICAL, date: '2027-07-09' },
      { exam: CLASSICAL, date: '2027-12-03' },
    ],
  },
]

export const TRINITY_CLOSES_DAYS_BEFORE = 28
export const BOOK_BY_DAYS_BEFORE_CLOSING = 7

function yearOf(iso: string): number {
  return Number(iso.slice(0, 4))
}

export function upcomingVenues(today: Date, venues: ExamVenue[] = EXAM_VENUES): ExamVenueRows[] {
  const from = isoDay(today)

  return venues
    .map((venue) => ({
      name: venue.name,
      area: venue.area,
      days: venue.days
        .filter((d) => d.date >= from)
        .sort((a, b) => a.date.localeCompare(b.date))
        .map((d) => {
          const closes = d.closes ?? addDaysIso(d.date, -TRINITY_CLOSES_DAYS_BEFORE)
          return {
            exam: d.exam,
            day: formatShortDay(d.date),
            bookBy: formatShortDay(addDaysIso(closes, -BOOK_BY_DAYS_BEFORE_CLOSING), false),
            closes: formatShortDay(closes, false),
          }
        })
    }))
    .filter((venue) => venue.days.length > 0)
}

export function examDatesYears(today: Date, venues: ExamVenue[] = EXAM_VENUES): string {
  const from = isoDay(today)
  const years = [...new Set(venues.flatMap((v) => v.days).filter((d) => d.date >= from).map((d) => yearOf(d.date)))].sort()

  return years.join(' and ')
}
