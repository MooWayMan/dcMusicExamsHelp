// resources/js/data/emailSections.ts

// Ready-made pieces of a group email, and the emails a new one can start from.
// Exam days and the venue access notes come from data/examDates.ts, so an
// email can never disagree with the Exam Dates page.

import { upcomingVenues } from '@/data/examDates'
import type { BlockType, ColumnItem, EmailBlock, EmailContent, EmailDesign } from '@/types/groupEmails'

const SITE = 'https://musicexams.help'
const PICTURES = 'https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp'

/** What the ready-made pieces are written from. `commission` is the scheme's own figures, or null once its year is over. */
export interface EmailFacts {
  today: Date
  commission: { year: number; percent: number; faceToFace: { from: number; percent: number } } | null
}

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
  return { image: '', alt: '', title: '', text: '', label: '', url: '', ...details }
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

function examDates({ today }: EmailFacts): EmailBlock[] {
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

function certificates(): EmailBlock[] {
  return [newBlock('image', { size: 'large', align: 'center', image: `${PICTURES}/musicStudioTeachCerts.png`, alt: 'Certificates for teachers and pupils on a music studio wall' })]
}

function website(): EmailBlock[] {
  return [
    newBlock('heading', { tone: 'soft', align: 'center', text: 'Your website for Trinity exams' }),
    newBlock('text', {
      tone: 'soft',
      align: 'center',
      text: "A free resource for teachers and parents booking through centre 120. It answers the questions parents always ask: what's the difference between digital and face-to-face, how long until results come through, and what does my child need to bring on the day?",
    }),
    newBlock('button', { tone: 'soft', align: 'center', text: 'Explore the site', url: SITE }),
  ]
}

function commission({ commission: scheme }: EmailFacts): EmailBlock[] {
  if (!scheme) {
    return []
  }

  return [
    newBlock('heading', { tone: 'blue', align: 'center', text: `Earn ${scheme.percent}% commission in ${scheme.year}` }),
    newBlock('text', {
      tone: 'blue',
      align: 'center',
      text: `Teachers and schools can earn ${scheme.percent}% of the fee on every digital practical exam booked through centre 120, from your first pupil. Face-to-face earns from ${scheme.faceToFace.percent}% when you bring ${scheme.faceToFace.from} or more pupils to a session. It's free to join.`,
    }),
    newBlock('button', { tone: 'blue', align: 'center', text: 'See how it works', url: `${SITE}/teacher-commission?utm_source=email` }),
  ]
}

function rewards(): EmailBlock[] {
  return [
    newBlock('heading', { align: 'center', text: 'For you and your students' }),
    newBlock('columns', {
      items: [
        newColumn({ title: 'Hall of Fame', text: 'The top scorers each quarter earn a Showstopper or Centre Stage Certificate, plus a £20 gift token (shared if there is a tie).', label: 'See the Hall of Fame', url: `${SITE}/recognition` }),
        newColumn({ title: 'Prize draws', text: 'Every exam booked through centre 120 is an entry. Each quarter one student and one teacher win a £50 gift token.', label: 'How it works', url: `${SITE}/incentives` }),
      ],
    }),
    newBlock('columns', {
      align: 'center',
      items: [
        newColumn({ image: `${PICTURES}/awardTA40.png`, alt: 'Top Award certificate for teachers' }),
        newColumn({ image: `${PICTURES}/certStu_5.png`, alt: 'Showstopper Certificate for students' }),
      ],
    }),
  ]
}

export interface EmailSection {
  value: string
  label: string
  blocks: (facts: EmailFacts) => EmailBlock[]
  /** Promotes something, so it is never offered in an Exam updates email. */
  newsOnly?: boolean
}

export const EMAIL_SECTIONS: EmailSection[] = [
  { value: 'dates', label: 'Next exam dates, with access notes', blocks: examDates },
  { value: 'type120', label: 'Please type 120', blocks: type120 },
  { value: 'address', label: 'Change of email address', blocks: changeOfAddress },
  { value: 'dashboard', label: 'Your free dashboard', blocks: dashboard },
  { value: 'commission', label: 'Earn commission', blocks: commission, newsOnly: true },
  { value: 'rewards', label: 'Hall of Fame and prize draws', blocks: rewards, newsOnly: true },
  { value: 'website', label: 'About the website', blocks: website },
  { value: 'certificates', label: 'Certificates picture', blocks: certificates },
]

export interface EmailStarter {
  value: string
  label: string
  hint: string
  content: (facts: EmailFacts) => EmailContent
}

function email(details: Partial<EmailContent>): EmailContent {
  return {
    subject: '',
    preview_text: '',
    stream: 'news',
    audience: { group: 'everyone', role: 'anyone', list_id: null, except_list_id: null, skip_news: false },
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
    content: (facts) =>
      email({
        subject: 'Trinity exam dates for Liverpool and Wirral',
        stream: 'updates',
        blocks: [
          newBlock('heading', { size: 'large', tone: 'blue', align: 'center', text: 'Trinity exam dates' }),
          newBlock('text', { text: 'Hi {first_name},\n\nHere are the next Trinity face-to-face exam dates for Liverpool and Wirral.' }),
          ...examDates(facts),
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
    value: 'usual',
    label: 'Your usual email',
    hint: 'News and offers: your HubSpot email, with the message first and the pictures lower down',
    // Headline, message and button come before any picture, so an email app
    // that hides pictures still shows everything that matters.
    content: (facts) =>
      email({
        blocks: [
          newBlock('heading', { size: 'large', tone: 'blue', align: 'center', text: 'Your headline' }),
          hello(),
          newBlock('button', { text: 'Find out more', url: SITE }),
          ...type120(),
          ...commission(facts),
          ...certificates(),
          ...website(),
          ...rewards(),
          ...dashboard(),
          signOff(),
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
