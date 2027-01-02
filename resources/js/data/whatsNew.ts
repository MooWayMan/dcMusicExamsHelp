// resources/js/data/whatsNew.ts

import { PoundSterling, GraduationCap, Headphones } from 'lucide-vue-next'
import type { Component } from 'vue'
import { DIPLOMAS, PERFORMANCE_DIPLOMAS_ID } from '@/data/diplomas'
import { SUCCESS_STORIES_PATH } from '@/data/successStories'

// The "What's new" cards on the homepage, for people who have looked round the
// site before. Three at most: when something new comes along, the oldest goes.

export interface NewThing {
  /** What Site Stats files a press under. */
  id: string
  title: string
  detail: string
  link: string
  linkText: string
  icon: Component
  image: string
  imageAlt: string
  imageFrom?: 'top' | 'center'
  imageNote?: string
  /** Only while the commission scheme is open. */
  needsCommissionScheme?: boolean
}

// Diplomas start at ATCL, so hers is the right gown for the card.
const atcl = DIPLOMAS[0]

export const WHATS_NEW: NewThing[] = [
  {
    id: 'commission',
    title: 'Earn Commission',
    detail: 'Teachers and schools can now earn money back on the exams their pupils take, which helps with their teaching business.',
    link: '/teacher-commission',
    linkText: 'See how it works',
    icon: PoundSterling,
    // By Sable Flow on Unsplash, free to use: unsplash.com/photos/OHLM_D2a8Ts
    image: '/images/two-music-teachers.webp',
    imageAlt: 'Two musicians talking, one with an electric guitar and one holding drumsticks',
    needsCommissionScheme: true,
  },
  {
    id: 'success-stories',
    title: 'Success Stories',
    detail: 'You can go a long way in music. Meet professionals who hold a Trinity diploma, and hear some of them play.',
    link: SUCCESS_STORIES_PATH,
    linkText: 'Meet the musicians',
    icon: Headphones,
    // By Lucas Alexander on Unsplash, free to use: unsplash.com/photos/Qga8Hcxu-bA
    image: '/images/big-band-trumpets.webp',
    imageAlt: 'The trumpet section of a big band playing on stage',
  },
  {
    id: 'diplomas',
    title: 'Diplomas for Teachers',
    detail: 'Could this be your year? Teachers can take any diploma, in performing or teaching, and add letters after their name.',
    // The performance diplomas come first on that page, with the teaching ones below.
    link: `/exam-guide/grades-explained#${PERFORMANCE_DIPLOMAS_ID}`,
    linkText: 'See the diplomas',
    icon: GraduationCap,
    image: atcl.photo,
    imageAlt: atcl.photoAlt,
    imageFrom: 'top',
    imageNote: 'AI-generated picture',
  },
]
