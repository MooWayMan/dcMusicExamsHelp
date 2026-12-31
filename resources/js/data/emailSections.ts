// resources/js/data/emailSections.ts

// Ready-made pieces of a group email, and the emails a new one can start from.
// Exam days and the venue access notes come from data/examDates.ts, so an
// email can never disagree with the Exam Dates page.

import { upcomingVenues } from '@/data/examDates'
import type { BlockType, ColumnItem, EmailBlock, EmailContent, EmailDesign } from '@/types/groupEmails'

const SITE = 'https://musicexams.help'

let made = 0

export function newBlock(type: BlockType, details: Partial<EmailBlock> = {}): EmailBlock {
  made += 1

  return {
    id: `b${Date.now().toString(36)}${made}`,
    type,
    tone: 'white',
    align: 'left',
    size: 'medium',
    text: '',
    url: '',
    image: '',
    alt: '',
    items: type === 'columns' ? [newColumn(), newColumn()] : [],
    ...details,
  }
}

export function newColumn(details: Partial<ColumnItem> = {}): ColumnItem {
  return { title: '', text: '', label: '', url: '', ...details }
}

export const BLOCK_NAMES: Record<BlockType, string> = {
  heading: 'Heading',
  text: 'Text',
  button: 'Button',
  image: 'Picture',
  columns: 'Columns',
  divider: 'Line',
  space: 'Gap',
}

export const DEFAULT_DESIGN: EmailDesign = {
  header: 'logo',
  header_tone: 'white',
  button_colour: 'accent-dark',
  button_shape: 'rounded',
  font: 'sans',
}

function examDates(today: Date): EmailBlock[] {
  return upcomingVenues(today).flatMap((venue) => {
    const next = venue.sessions[0]
    const days = next.days.map((d) => `- **${d.exam}:** ${d.day}. Book by ${d.bookBy}`)

    return [
      newBlock('heading', { size: 'small', text: `${venue.name}, ${next.label}` }),
      newBlock('text', { text: [days.join('\n'), venue.access].filter(Boolean).join('\n\n') }),
    ]
  })
}

function type120(): EmailBlock[] {
  return [
    newBlock('heading', { size: 'small', tone: 'soft', text: 'Please type 120 every time you book' }),
    newBlock('text', {
      tone: 'soft',
      text: 'Trinity has changed its booking site, so please type **120** in the referral code box every time you book a digital exam. It also needs typing in when a parent is the one paying.',
    }),
  ]
}

// Paul's rule: this stays in every email until about November 2027.
function changeOfAddress(): EmailBlock[] {
  return [
    newBlock('heading', { size: 'small', tone: 'soft', align: 'center', text: 'Change of email address' }),
    newBlock('text', {
      tone: 'soft',
      align: 'center',
      text: "Please save **musicexams@musicexams.help**. That's now my dedicated address for all Trinity exam communications at centre 120. The old paul.sheridan@trinitycollege.co.uk address is being phased out at Trinity's request. Same Paul, same exam centre, just a new email.",
    }),
  ]
}

function dashboard(): EmailBlock[] {
  return [
    newBlock('heading', { tone: 'dark', align: 'center', text: 'Your free dashboard' }),
    newBlock('text', { tone: 'dark', align: 'center', text: "Your pupils' bookings, results and certificates in one place." }),
    newBlock('button', { tone: 'dark', align: 'center', text: 'Open your dashboard', url: `${SITE}/dashboard` }),
  ]
}

export interface EmailSection {
  value: string
  label: string
  blocks: (today: Date) => EmailBlock[]
}

export const EMAIL_SECTIONS: EmailSection[] = [
  { value: 'dates', label: 'Next exam dates, with access notes', blocks: examDates },
  { value: 'type120', label: 'Please type 120', blocks: type120 },
  { value: 'address', label: 'Change of email address', blocks: changeOfAddress },
  { value: 'dashboard', label: 'Your free dashboard', blocks: dashboard },
]

export interface EmailStarter {
  value: string
  label: string
  hint: string
  content: (today: Date) => EmailContent
}

function email(details: Partial<EmailContent>): EmailContent {
  return {
    subject: '',
    preview_text: '',
    stream: 'news',
    audience: { group: 'everyone', role: 'anyone', list_id: null, except_list_id: null },
    design: { ...DEFAULT_DESIGN },
    blocks: [],
    ...details,
  }
}

const hello = () => newBlock('text', { text: 'Hi {first_name},\n\n' })
const signOff = () => newBlock('text', { text: 'If you have a question, just reply to this email.\n\nMany thanks,\n\nPaul Sheridan' })

export const EMAIL_STARTERS: EmailStarter[] = [
  {
    value: 'dates',
    label: 'Exam dates',
    hint: 'Exam updates: the next dates, when to book by, and typing 120',
    content: (today) =>
      email({
        subject: 'Trinity exam dates for Liverpool and Wirral',
        stream: 'updates',
        blocks: [
          newBlock('heading', { size: 'large', tone: 'blue', align: 'center', text: 'Trinity exam dates' }),
          newBlock('text', { text: 'Hi {first_name},\n\nHere are the next Trinity face-to-face exam dates for Liverpool and Wirral.' }),
          ...examDates(today),
          newBlock('button', { text: 'See dates and fees', url: `${SITE}/exam-fees#dates` }),
          ...type120(),
          signOff(),
          ...changeOfAddress(),
        ],
      }),
  },
  {
    value: 'news',
    label: 'News',
    hint: 'News and offers: a banner, your news and a button',
    content: () =>
      email({
        blocks: [
          newBlock('heading', { size: 'large', tone: 'blue', align: 'center', text: 'Your headline' }),
          hello(),
          newBlock('button', { text: 'Find out more', url: SITE }),
          signOff(),
          ...dashboard(),
          ...changeOfAddress(),
        ],
      }),
  },
  {
    value: 'letter',
    label: 'Plain letter',
    hint: 'Looks like an ordinary email from you',
    content: () => email({ design: { ...DEFAULT_DESIGN, header: 'none' }, blocks: [hello(), signOff(), ...changeOfAddress()] }),
  },
  {
    value: 'blank',
    label: 'Blank',
    hint: 'Just your logo',
    content: () => email({}),
  },
]
