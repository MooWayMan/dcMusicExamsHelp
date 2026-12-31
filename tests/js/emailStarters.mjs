// tests/js/emailStarters.mjs
//
// Prints the email designs as the page would make them, for
// tests/Feature/GroupEmailTest.php. With "updates": only what an Exam updates
// email is offered.

import { EMAIL_SECTIONS, EMAIL_STARTERS } from '@/data/emailSections'

const facts = { today: new Date(2027, 0, 4, 12), commission: { year: 2027, percent: 12, faceToFace: { from: 5, percent: 10 } } }
const starters = Object.fromEntries(EMAIL_STARTERS.map((s) => [s.value, s.content(facts)]))

console.log(
  JSON.stringify(
    process.argv[2] === 'updates'
      ? [Object.values(starters).filter((s) => s.stream === 'updates'), EMAIL_SECTIONS.filter((s) => !s.newsOnly).map((s) => s.blocks(facts))]
      : starters,
  ),
)
