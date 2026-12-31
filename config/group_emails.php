<?php

// config/group_emails.php

/*
| Group emails: one email to many people, written in admin (Emails) and sent
| from the app through the same mailer as every other email it sends.
|
| Colours are written out here because an email can't use the site's CSS. They
| are the brand tokens in resources/css/app.css, and GroupEmailDesignTest
| fails if the two ever disagree.
*/

return [
    'from' => [
        'address' => 'musicexams@musicexams.help',
        'name' => 'Paul Sheridan, musicExams.help',
    ],

    /*
    | Google allows 2,000 messages a day from the account, over a rolling 24
    | hours, and Paul's own emails count too, so this leaves him 500.
    */
    'daily_limit' => 1500,

    // One press of the sending loop: stop after this many, or this many seconds.
    'batch_size' => 10,
    'batch_seconds' => 15,

    'logo' => 'https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/musicexamshelp_logo2.png',

    'colours' => [
        'primary' => '#0f1729',
        'accent' => '#3c83f6',
        'accent-dark' => '#0b64f4',
        'success' => '#931f33',
        'surface' => '#ffffff',
        'surface-soft' => '#f1f5f9',
        'bg' => '#f8fafc',
        'border' => '#e1e7ef',
        'text' => '#0f1729',
        'text-soft' => '#566376',
        'text-inverse' => '#ffffff',
    ],
];
