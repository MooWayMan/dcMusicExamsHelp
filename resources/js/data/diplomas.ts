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
