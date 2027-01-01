// resources/js/types/groupEmails.ts

import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'

export type EmailStream = 'news' | 'updates'
export type BlockType = 'heading' | 'text' | 'button' | 'image' | 'columns' | 'divider' | 'space'
export type BlockTone = 'white' | 'soft' | 'blue' | 'dark'
export type BlockAlign = 'left' | 'center'
export type BlockSize = 'small' | 'medium' | 'large'

export interface ColumnItem {
  image: string
  alt: string
  title: string
  text: string
  label: string
  url: string
}

export interface EmailBlock {
  id: string
  type: BlockType
  tone: BlockTone
  align: BlockAlign
  size: BlockSize
  text: string
  url: string
  image: string
  alt: string
  items: ColumnItem[]
}

export interface EmailDesign {
  header: 'logo' | 'name' | 'none'
  header_tone: BlockTone
  button_colour: 'accent-dark' | 'primary' | 'success'
  button_shape: 'rounded' | 'square' | 'pill'
  font: 'sans' | 'serif'
}

export interface EmailAudience {
  group: string
  role: string
  list_id: number | null
  except_list_id: number | null
  /** Exam updates only: leave out anyone who also gets News and offers. */
  skip_news: boolean
}

export interface EmailContent {
  subject: string
  preview_text: string
  stream: EmailStream
  audience: EmailAudience
  design: EmailDesign
  blocks: EmailBlock[]
}

export interface EmailDraft extends EmailContent {
  id: number
  template_name: string | null
}

/** What the server says after every save. */
export interface EmailState {
  html: string
  count: number
  problems: string[]
}

export interface EmailChoices {
  streams: SelectOption<EmailStream>[]
  groups: SelectOption<string>[]
  roles: SelectOption<string>[]
  lists: SelectOption<number>[]
}

export interface EmailRow {
  id: number
  subject: string
  status: 'draft' | 'sending' | 'sent' | 'stopped'
  stream: string
  changed: string
  changed_at: string
  recipients_count: number
  sent_count: number
}

export interface SendProgress {
  status: EmailRow['status']
  total: number
  sent: number
  waiting: number
  other: number
}

export interface RecipientRow {
  id: number
  name: string
  email: string
  status: string
  reason: string | null
  sent_at: string | null
  sent_label: string | null
}

export interface EmailPerson {
  id: number
  name: string
  email: string
  news: boolean
  /** How they told Paul yes, if they didn't tick it themselves. */
  news_how: string | null
  news_stopped: string | null
  can_say_yes: boolean
  updates: boolean
  blocked: string | null
}

/** Someone known from exam bookings who isn't on the email lists. */
export interface BookingContact {
  id: number
  name: string
  email: string
}

/** A row on Email Lists: someone on the lists, or known only from bookings. */
export type ListedPerson = Omit<EmailPerson, 'id'> & {
  id: string
  personId: number
  /** Where a "They said yes" for them is sent. */
  saidYesUrl: string
}

export interface HandMadeList {
  id: number
  name: string
  members: number[]
}

export interface StreamCount extends SelectOption<EmailStream> {
  count: number
}

export interface HubSpotResult {
  added: number
  turned_on: number
  already_on: number
  unsubscribed: number
  dead: number
  invalid: string[]
  left_alone: string[]
}
