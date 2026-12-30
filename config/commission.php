<?php

// config/commission.php

// The teacher commission scheme's figures, written down once. The page, its
// calculator and the admin list read them from here. The rules a teacher
// agrees to are in config/commission_rules.php; CommissionSchemeTest checks
// the two agree.

return [
    // A one-year trial: only exams dated in this year earn commission. No back
    // pay for earlier exams.
    'year' => 2027,

    // Percentages of Trinity's exam fee.
    'digital_percent' => 12,
    'face_to_face' => [
        ['from' => 5, 'to' => 9, 'percent' => 10],
        ['from' => 10, 'to' => null, 'percent' => 12],
    ],

    // Less than this carries over to the next month (someone leaving is paid
    // whatever they have earned).
    'minimum_payment_pence' => 1000,
];
