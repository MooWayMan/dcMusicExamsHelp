<?php

// config/commission_rules.php

// The scheme rules, written down once. The rules page, the email sent on
// joining and the copy saved with each person who joins all come from here.
//
// Once anyone has joined on the live site, any change to the wording needs a
// new version number and date, so the record of who agreed to what stays true.
//
// A block is either ['text' => ..., 'lead' => optional bold opening] or
// ['list' => [...]]. Plain text only.

return [
    'version' => 1,
    'date' => '2026-12-29',
    'sections' => [
        [
            'title' => '1. Who runs the scheme',
            'blocks' => [
                ['text' => 'The scheme is run by Paul Sheridan, a sole trader, as musicExams.help (Trinity Registered Exam Centre 120). In these rules, “I” and “me” mean Paul Sheridan, and “you” means the teacher or school that has joined. The commission comes from me. Trinity College London does not run the scheme and is not responsible for it.'],
                ['lead' => 'A trial for 2027.', 'text' => 'The scheme covers exams dated from 1 January to 31 December 2027. If it goes well I hope to carry on in 2028, and I’ll email you before the end of 2027 to let you know.'],
            ],
        ],
        [
            'title' => '2. Who can join',
            'blocks' => [
                ['text' => 'Music teachers aged 18 or over, and schools, in the UK. It’s free and optional. A school is signed up by its owner or someone who runs it, not by one of its teachers.'],
            ],
        ],
        [
            'title' => '3. What you earn',
            'blocks' => [
                ['list' => [
                    'Digital practical grades and diplomas: 12% of the exam fee, from your first pupil.',
                    'Face-to-face, 5 to 9 pupils in one session: 10% of the exam fees.',
                    'Face-to-face, 10 or more pupils in one session: 12% of the exam fees.',
                    'Theory exams don’t earn commission and don’t count towards your 5 or 10.',
                    'The exam fee is what Trinity charges for that exam. If you add an admin fee of your own on top, that part doesn’t earn commission.',
                    'The face-to-face rate applies to all your pupils in that session, not just those after the fifth or tenth.',
                    'Classical & Jazz and Rock & Pop are separate sessions, so your pupils are counted separately for each. Within a session, Liverpool and Wirral count together, even if your pupils are on different days.',
                    'Fewer than 5 face-to-face pupils in a session earns no commission.',
                ]],
            ],
        ],
        [
            'title' => '4. Which exams count',
            'blocks' => [
                ['text' => 'An exam counts when all of these are true:'],
                ['list' => [
                    'You joined the scheme before the exam was booked.',
                    'It was booked through centre 120. For digital exams, 120 must be entered as the referral code when booking. I can’t add it afterwards.',
                    'The exam date is in 2027.',
                    'The exam fee was paid to Trinity and hasn’t been refunded.',
                ]],
                ['text' => 'If a pupil misses the exam, you still earn your commission, because the fee was paid. If the fee is refunded, the entry doesn’t count.'],
                ['lead' => 'Re-entry permits.', 'text' => 'You’re paid commission on the first entry. When the pupil uses the permit, there’s no second commission, and they aren’t counted again towards your 5 or 10.'],
            ],
        ],
        [
            'title' => '5. Whose pupil is it?',
            'blocks' => [
                ['list' => [
                    'The commission goes to whoever is paid for the pupil’s lessons.',
                    'If parents pay the teacher, it goes to the teacher. That includes teachers who give lessons in a school, even if the school’s name is on the entry or the certificate.',
                    'If parents pay a music school, or a school that employs the teacher, it goes to the school. How the school uses it, including whether it shares it with its teachers, is the school’s decision.',
                    'It doesn’t matter whether the school, the teacher or a parent makes the booking.',
                    'If a parent books, please send me the pupil’s name as soon as you can, so I know they’re yours. For face-to-face exams I need it by the booking closing date. For digital exams I need it before I work out the commission for the month that exam was in. After that I can’t add it.',
                    'Each pupil’s exam is counted once. If two people claim the same pupil, I’ll ask you both, and hold the payment until it’s settled.',
                ]],
            ],
        ],
        [
            'title' => '6. How you’re paid',
            'blocks' => [
                ['list' => [
                    'I pay by bank transfer once a month, and send you a list of what’s included. Exams are normally paid for by the end of the month after the exam.',
                    'I pay once you have £20 or more to come. Smaller amounts carry over.',
                    'I’ll ask for your bank details when your first payment is due, and check them with you by phone.',
                    'If an exam is refunded after I’ve paid you for it, I’ll take that amount off your next payment.',
                    'You’re responsible for any tax due on what you earn.',
                ]],
            ],
        ],
        [
            'title' => '7. Your own exam day, or your own venue',
            'blocks' => [
                ['text' => 'Both are by arrangement only. Please ask me before promising anything to families.'],
                ['lead' => 'A morning or day for your own pupils.', 'text' => 'If you’re bringing 10 or more and would like this, contact me before anyone books. Once it’s arranged, please make all the bookings yourself.'],
                ['lead' => 'Your own venue.', 'text' => 'These rules apply as well:'],
                ['list' => [
                    'Exam fees for the day usually need to come to at least £500. I’ll confirm the day after bookings close.',
                    'The venue must be in or close to Liverpool or Wirral, because travel comes out of the examiner’s day.',
                    'The venue must meet Trinity’s requirements. It can’t be a private home.',
                    'You provide the room, a suitable piano and a steward. The steward must be a responsible adult, other than the teacher, with a current DBS check.',
                    'If the day can’t go ahead, your pupils move to one of my normal exam days.',
                ]],
                ['text' => 'A digital piano is fine up to Grade 5 if it meets Trinity’s requirements and every candidate agrees beforehand. For Grade 6 and above, please ask me first.'],
            ],
        ],
        [
            'title' => '8. Being fair to families',
            'blocks' => [
                ['list' => [
                    'Choose the exam that’s right for the pupil. Don’t put pressure on anyone to book because of the commission.',
                    'If a family asks whether you earn commission, tell them.',
                    'If you work for a school or music service, check that its rules allow you to receive commission.',
                    'Please don’t describe the scheme as a Trinity offer, or use Trinity’s logo to promote it.',
                ]],
            ],
        ],
        [
            'title' => '9. Your information',
            'blocks' => [
                ['list' => [
                    'I keep your name, email address, pupil numbers, the pupils’ exams I’ve counted for you, your payments, and which version of these rules you agreed to. I need these to run the scheme and pay you.',
                    'Your bank details are kept in my business banking app, never on the website.',
                    'I use pupils’ names only to match exams to the right teacher or school.',
                    'Payment records are kept for as long as tax law requires.',
                    'You’ll get emails about the scheme itself, such as payments and rule changes. News and offers are separate and optional, and don’t affect what you earn.',
                ]],
                ['text' => 'The full privacy policy is at musicexams.help/privacy.'],
            ],
        ],
        [
            'title' => '10. Changes and leaving',
            'blocks' => [
                ['list' => [
                    'I can change or end this scheme at any time, with at least three months’ notice by email. Anything you’ve already earned is always paid.',
                    'You can leave at any time by emailing me. I’ll pay what you’ve already earned, even if it’s under £20.',
                    'I can remove anyone who gives false information or breaks these rules. I’ll tell you why, and pay anything you’ve fairly earned.',
                ]],
            ],
        ],
        [
            'title' => '11. Questions or problems',
            'blocks' => [
                ['text' => 'Email musicexams@musicexams.help. If you think a payment is wrong, tell me within three months of receiving it and I’ll check it.'],
            ],
        ],
    ],
];
