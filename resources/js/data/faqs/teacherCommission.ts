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
      answer: "By bank transfer, once a month. Exams are normally paid for by the end of the month after the exam. Once you have £20 or more to come, I'll ask where you'd like it sent. Smaller amounts carry over.",
      keywords: ['commission', 'bank transfer', 'payment'],
    },
    {
      question: 'Do I earn commission if a parent makes the booking?',
      answer: "Yes. Ask them to use centre 120, then send me the pupil's name as soon as you can so I know they're yours.",
      keywords: ['parent books', 'commission'],
    },
    {
      question: 'I teach at a school. Who gets the commission?',
      answer: "Whoever the parents pay for the lessons. If they pay you, it's yours, even if you teach in a school or put the school's name on the certificate. If they pay a music school, it goes to the music school, which decides how to use it.",
      keywords: ['school', 'commission'],
    },
  ],
}

export default page
