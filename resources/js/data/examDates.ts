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

import { addDaysIso, formatDay, formatShortDay, isoDay } from '@/data/examFees'

export interface ExamDay {
  exam: string
  date: string
  closes?: string
}

export interface ExamVenue {
  name: string
  area: string
  // Getting in and up to the exam room, shown under the venue's name.
  // Paul, 9 Dec 2026: Learn Music has caused problems in the past, so its
  // steps and stairs are said up front; Wirral says it has
  // none (Emily, 30 Dec 2026), so nobody takes Learn Music's note as both.
  access?: string
  days: ExamDay[]
}

export interface ExamDayRow {
  exam: string
  day: string
  bookBy: string
  closes: string
}

export interface ExamSessionRows {
  label: string
  days: ExamDayRow[]
}

export interface ExamVenueRows {
  name: string
  area: string
  access?: string
  sessions: ExamSessionRows[]
}

const CLASSICAL = 'Classical & Jazz'
const ROCK_POP = 'Rock & Pop'

export const EXAM_VENUES: ExamVenue[] = [
  {
    name: 'Liverpool — Learn Music',
    area: 'Stoneycroft, L13',
    access:
      'There are a few steps at the entrance, and the exam room is on the second floor, reached by stairs. If you or your carer cannot manage steps or stairs, please email musicexams@musicexams.help as soon as you have booked. We can arrange a ground-floor exam at a suitable time and help with getting into the building.',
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
    access: 'There are no steps or stairs at this venue, and wheelchair access is fine.',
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

// A session is the days a venue runs in one month: "March 2027".
function sessionLabel(iso: string): string {
  return formatDay(`${iso.slice(0, 7)}-01`).replace(/^1 /, '')
}

function toRow(day: ExamDay): ExamDayRow {
  const closes = day.closes ?? addDaysIso(day.date, -TRINITY_CLOSES_DAYS_BEFORE)
  return {
    exam: day.exam,
    day: formatShortDay(day.date, false),
    bookBy: formatShortDay(addDaysIso(closes, -BOOK_BY_DAYS_BEFORE_CLOSING), false),
    closes: formatShortDay(closes, false),
  }
}

export function upcomingVenues(today: Date, venues: ExamVenue[] = EXAM_VENUES): ExamVenueRows[] {
  const from = isoDay(today)

  return venues
    .map((venue) => ({
      name: venue.name,
      area: venue.area,
      access: venue.access,
      sessions: venue.days
        .filter((d) => d.date >= from)
        .sort((a, b) => a.date.localeCompare(b.date))
        .reduce<ExamSessionRows[]>((sessions, d) => {
          const label = sessionLabel(d.date)
          const last = sessions[sessions.length - 1]
          if (last?.label === label) last.days.push(toRow(d))
          else sessions.push({ label, days: [toRow(d)] })
          return sessions
        }, []),
    }))
    .filter((venue) => venue.sessions.length > 0)
}

export function examDatesYears(today: Date, venues: ExamVenue[] = EXAM_VENUES): string {
  const from = isoDay(today)
  const years = [...new Set(venues.flatMap((v) => v.days).filter((d) => d.date >= from).map((d) => yearOf(d.date)))].sort()

  return years.join(' and ')
}
