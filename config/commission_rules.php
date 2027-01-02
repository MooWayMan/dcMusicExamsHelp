<?php

// config/commission_rules.php

// The scheme rules, written down once. The rules page, the email sent on
// joining and the copy saved with each person who joins all come from here.
//
// Once anyone has joined on the live site, any change to the wording needs a
// new version number and date, so the record of who agreed to what stays true.
//
// Version 2 (2 Jan 2027): a teacher taking an exam themselves earns on it, and
// counts towards their own 5 or 10. Also an example of Classical & Jazz and
// Rock & Pop being counted separately, which was always the rule. And every
// player or singer in a Group Certificate exam counts as one pupil.
//
// A block is either ['text' => ..., 'lead' => optional bold opening] or
// ['list' => [...]]. Plain text only.

return [
    'version' => 2,
    'date' => '2027-01-02',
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
                ['text' => 'Music teachers aged 18 or over, and schools, in the UK. It’s free and optional. A school is signed up by its owner or its admin, not by one of its teachers.'],
                ['lead' => 'If you’re 16 or 17,', 'text' => 'you’re welcome too, but a parent or guardian needs to email me to agree before you join. You must be 18 to book Trinity digital exams, so a parent will need to make those bookings.'],
            ],
        ],
        [
            'title' => '3. What you earn',
            'blocks' => [
                ['list' => [
                    'Digital practical grades and diplomas: 12% of the exam fee, from your first pupil.',
                    'Face-to-face, 5 to 9 pupils in one session: 10% of the exam fees.',
                    'Face-to-face, 10 or more pupils in one session: 12% of the exam fees.',
                    'Music theory, drama and English language exams don’t earn commission and don’t count towards your 5 or 10.',
                    'The exam fee is what Trinity charges for that exam. If you add an admin fee of your own on top, that part doesn’t earn commission.',
                    'The face-to-face rate applies to all your pupils in that session, not just those after the fifth or tenth.',
                    'Classical & Jazz and Rock & Pop are separate sessions, so your pupils are counted separately for each. For example, 3 Rock & Pop pupils and 2 Classical & Jazz pupils don’t add up to 5, so they wouldn’t earn commission. Within a session, Liverpool and Wirral count together, even if your pupils are on different days.',
                    'Fewer than 5 face-to-face pupils in a session earns no commission.',
                    'Teachers count too. If you, or a teacher at your school, take an exam yourselves, such as a diploma, it earns commission in the same way and counts towards your 5 or 10.',
                    'If a group, band or choir takes a Group Certificate exam together, every player or singer counts as one pupil towards your 5 or 10.',
                ]],
            ],
        ],
        [
            'title' => '4. Which exams count',
            'blocks' => [
                ['text' => 'An exam counts when all of these are true:'],
                ['list' => [
                    'You joined the scheme before the exam was booked.',
                    'It’s a Trinity music exam, booked through centre 120. For digital exams, 120 must be entered as the referral code when booking. I can’t add it afterwards.',
                    'The exam date is in 2027.',
                    'The exam fee was paid to Trinity and hasn’t been refunded.',
                    'Trinity has confirmed it to me as a centre 120 exam, with its order number.',
                ]],
                ['text' => 'If a pupil misses the exam, you still earn your commission, because the fee was paid. If the fee is refunded, the entry doesn’t count.'],
                ['lead' => 'Re-entry permits.', 'text' => 'You’re paid commission on the first entry. When the pupil uses the permit, there’s no second commission, and they aren’t counted again towards your 5 or 10.'],
            ],
        ],
        [
            'title' => '5. Who gets the commission?',
            'blocks' => [
                ['list' => [
                    'The commission goes to the applicant, the person or school who makes the booking, as long as they’ve joined.',
                    'If a parent makes the booking, I won’t know who teaches the pupil. The teacher or school can still earn the commission, if they’ve joined, but they must send me the pupil’s name: before bookings close for face-to-face, or before I work out that month’s commission for digital. I can’t add it later.',
                    'If you teach for a school, agree with them who books and who gets the commission.',
                    'Each exam is paid for once. If two people claim the same pupil, I’ll hold the payment until it’s settled.',
                ]],
            ],
        ],
        [
            'title' => '6. How you’re paid',
            'blocks' => [
                ['list' => [
                    'I pay by bank transfer once a month, and send you a list of what’s included. January’s exams are normally paid by the end of February, February’s by the end of March, and so on, once Trinity has confirmed them.',
                    'I pay once you have £10 or more to come. Smaller amounts carry over.',
                    'I’ll ask for your bank details when your first payment is due.',
                    'If an exam is refunded after I’ve paid you for it, I’ll take that amount off your next payment.',
                    'You’re responsible for any tax due on what you earn.',
                ]],
            ],
        ],
        [
            'title' => '7. Your own time slot, or your own venue',
            'blocks' => [
                ['text' => 'Both are by arrangement only. Please ask me before promising anything to families.'],
                ['lead' => 'A time slot for your own pupils.', 'text' => 'If you’re bringing 5 or more to one session and would like a time slot just for them, contact me before anyone books.'],
                ['lead' => 'Your own venue.', 'text' => 'I may be able to bring the exams to you, in or close to Liverpool or Wirral, if the fees come to at least £500. Contact me first.'],
            ],
        ],
        [
            'title' => '8. Being fair to families',
            'blocks' => [
                ['list' => [
                    'Choose the exam that’s right for the pupil. Don’t put pressure on anyone to book because of the commission.',
                    'If a family asks whether you earn commission, tell them.',
                    'If you work for a school or music service, check that its rules allow you to receive commission.',
                ]],
            ],
        ],
        [
            'title' => '9. Your information',
            'blocks' => [
                ['list' => [
                    'I keep your name, email address, pupil numbers, the exams you’ve earned commission on, your payments, and a copy of the rules you agreed to. I need these to run the scheme and pay you.',
                    'Your bank details are kept in my business banking app, never on the website. If you leave the scheme, you can ask me to delete them.',
                    'I use pupils’ names only to match exams to the right teacher or school.',
                    'I keep a record of what I’ve paid you for at least five years after the tax return it belongs to, because HMRC requires it.',
                    'You’ll get emails about the scheme, your pupils’ exams and important dates, such as payments, rule changes and closing dates. News and offers are separate and optional, and don’t affect what you earn.',
                ]],
                ['text' => 'The full privacy policy is at musicexams.help/privacy.', 'link' => ['words' => 'musicexams.help/privacy', 'href' => '/privacy']],
            ],
        ],
        [
            'title' => '10. Changes and leaving',
            'blocks' => [
                ['list' => [
                    'I can change or end this scheme at any time, and I’ll email you if I do. You’ll still be paid for exams booked before then, once Trinity has confirmed them.',
                    'You can leave at any time by emailing me. I’ll pay what you’ve already earned, even if it’s under £10.',
                    'I can remove anyone who gives false information or breaks these rules. I’ll tell you why, and pay anything you’ve fairly earned.',
                ]],
            ],
        ],
        [
            'title' => '11. Questions or problems',
            'blocks' => [
                ['text' => 'Email musicexams@musicexams.help. If you think a payment is wrong, tell me within three months of receiving it and I’ll check it.', 'link' => ['words' => 'musicexams@musicexams.help', 'href' => 'mailto:musicexams@musicexams.help']],
            ],
        ],
    ],
];
