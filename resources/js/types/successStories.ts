// resources/js/types/successStories.ts

/** A card as the public page gets it. `detail` is already safe to draw as HTML. */
export interface PublicStory {
  name: string
  letters: string | null
  /** The instrument, or the exam for a Trinity story. */
  subtitle: string
  detail: string
  link: string
  link_text: string | null
  youtube_id: string | null
}

export interface PublicStoryGroup {
  id: string
  title: string
  musicians: PublicStory[]
}

/** A card as admin gets it. */
export interface AdminStory {
  id: number
  section: string
  name: string
  letters: string | null
  subtitle: string
  detail: string
  link: string
  link_text: string | null
  proof_url: string | null
  /** The whole link, for the form box. */
  youtube: string | null
  is_hidden: boolean
  /** For reading, e.g. "2 Jan 2027". */
  checked: string
  /** For the date box, e.g. "2027-01-02". */
  checked_on: string
}
