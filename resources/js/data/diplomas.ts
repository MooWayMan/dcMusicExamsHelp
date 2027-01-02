// resources/js/data/diplomas.ts

// Trinity's three performance diplomas, written once: Grades Explained and
// Success Stories both read this. The levels and the academic dress are from
// Trinity's Classical Music Performance Diplomas syllabus (checked 2 Jan 2027).
// Trinity compares each one with a degree recital, never with a whole degree.
// The people in the photos are AI-generated, so any page showing one must say so.

export interface Diploma {
  letters: string
  name: string
  fullName: string
  level: string
  description: string
  dress: string
  photo: string
  photoAlt: string
}

export const DIPLOMAS: Diploma[] = [
  {
    letters: 'ATCL',
    name: 'Associate',
    fullName: 'Associate of Trinity College London',
    level: 'Comparable in standard to a first-year degree recital',
    description: 'The first diploma level, for performers who want to continue developing beyond the graded exams. You perform a 25–35 minute recital programme.',
    dress: 'Academic gown',
    photo: '/images/diploma-atcl.webp',
    photoAlt: 'A young woman smiling in a plain black academic gown',
  },
  {
    letters: 'LTCL',
    name: 'Licentiate',
    fullName: 'Licentiate of Trinity College London',
    level: 'Comparable in standard to a final-year degree recital',
    description: 'A demanding diploma requiring a 35–45 minute recital with a high level of technical mastery and interpretive depth.',
    dress: 'Gown, and a purple hood edged with mauve',
    photo: '/images/diploma-ltcl.webp',
    photoAlt: 'A man looking back over his shoulder in a black gown, with a purple hood edged with mauve down his back',
  },
  {
    letters: 'FTCL',
    name: 'Fellowship',
    fullName: 'Fellow of Trinity College London',
    level: 'Comparable in standard to a postgraduate recital',
    description: 'The highest performance diploma Trinity offers. A 50–60 minute recital at professional concert standard. Extremely prestigious.',
    dress: 'Gown, and a purple hood lined with mauve',
    photo: '/images/diploma-ftcl.webp',
    photoAlt: 'A woman looking back over her shoulder in a black gown, with a purple hood lined with mauve down her back',
  },
]

// The two teaching diplomas centre 120 can host, from Trinity's "Diplomas in
// Music: Performance and Teaching" syllabus (trinitycollege.com/resource/?id=4001,
// checked 2 Jan 2027). LTCL Music Teaching is left out: it is for whole classes
// and is examined at a school. Fees come from examFees by `feeName`.
export interface TeachingDiploma {
  title: string
  /** The same words as its two units in examFees. */
  feeName: string
  summary: string
  points: string[]
}

export const TEACHING_DIPLOMAS_ID = 'teaching-diplomas'
export const PERFORMANCE_DIPLOMAS_ID = 'performance-diplomas'

export const TEACHING_DIPLOMAS: TeachingDiploma[] = [
  {
    title: 'ATCL Principles of Teaching',
    feeName: 'ATCL Principles (Instrumental/Vocal Teaching)',
    summary: 'A good first teaching qualification. You don’t need to play a recital or bring a pupil.',
    points: [
      'For anyone aged 18 or over.',
      'Written work: about 4,000 words, sent in when you enter.',
      'On the day: 40 minutes, with a short talk, a musical test and a discussion with the examiner.',
    ],
  },
  {
    title: 'LTCL Instrumental/Vocal Teaching',
    feeName: 'LTCL Principles (Instrumental/Vocal Teaching)',
    summary: 'For teachers with more experience. The examiner watches you teach.',
    points: [
      'For anyone aged 21 or over.',
      'Written work: about 8,000 words, sent in when you enter.',
      'On the day: 60 minutes, with a 30-minute lesson with your own pupil or small group, a musical test and a discussion with the examiner.',
    ],
  },
]
