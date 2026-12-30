// resources/js/data/faqs/teacherCommission.ts

import type { FaqPage } from '@/lib/faqs'

// The FAQ on /teacher-commission. The page draws its accordion from this list and site
// search reads it too, so an answer is written here once.
const page: FaqPage = {
  path: '/teacher-commission',
  label: 'Teacher Commission FAQ',
  items: [
    {
      question: "What's the catch with earning commission?",
      answer: "There isn't one. It's free, there's no minimum for digital, and nobody pays more. You just need to use centre 120 on each booking. It's a trial for 2027, and I hope to carry on after that if it goes well.",
      keywords: ['commission', 'free', 'trial'],
    },
    {
      question: 'How do I get paid my commission?',
      answer: "By bank transfer, once a month. January's exams are normally paid by the end of February, February's by the end of March, and so on, once Trinity has confirmed them. When you have £10 or more to come, I'll ask where you'd like it sent. Smaller amounts carry over.",
      keywords: ['commission', 'bank transfer', 'payment'],
    },
    {
      question: 'Do I earn commission if a parent makes the booking?',
      answer: "Yes, but only if you tell me. When a parent books, I can't see who teaches the pupil. Ask them to use centre 120, then send me the pupil's name as soon as you can.",
      keywords: ['parent books', 'commission'],
    },
    {
      question: 'I teach at a school. Who gets the commission?',
      answer: "Whoever makes the booking, as long as they've joined. If you book, it's yours. If the school books, it goes to the school. Agree with your school who does it.",
      keywords: ['school', 'commission'],
    },
  ],
}

export default page
