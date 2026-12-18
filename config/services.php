<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'task_api' => [
        'token' => env('TASK_API_TOKEN'),
    ],

    /*
    | HubSpot — Private App token used to auto-sync consented subscribers into
    | the CRM (App\Services\HubSpot\HubSpotClient + App\Jobs\SyncSubscriberToHubSpot).
    |
    | `token` blank  => the sync job no-ops (staging/local + test are meant to
    |                   run with a blank token, exactly like the Mailchimp keys).
    |                   It is only ever read in PRODUCTION: there is one live
    |                   portal and no sandbox, and a local .env holding the live
    |                   token let the test suite push 137 fake example.com
    |                   contacts into it, 130 of them marked as consenting.
    | `consent_property` is the INTERNAL NAME of a boolean HubSpot contact
    |                   property we set to true/false to mirror marketing consent
    |                   so the "All Marketing Subscribers" smart list can filter on
    |                   it. Leave blank until the property exists in HubSpot.
    | `service_property` is the INTERNAL NAME of a boolean HubSpot contact
    |                   property we set to true for account holders (exam-admin
    |                   relationship) so a legitimate-interest "service/admin
    |                   updates" list can filter on it, independent of marketing
    |                   consent. Leave blank until the property exists in HubSpot
    |                   (the sync stays inert for service until it is set).
    */
    // Starting Paul's Claude scheduled tasks from /admin/claude-jobs. Live site
    // only, so staging can never set off a real job. The endpoint is
    // Anthropic's experimental "fire" API for a scheduled task.
    'claude_jobs' => [
        'enabled' => env('APP_ENV') === 'production',
        'fire_url' => 'https://api.anthropic.com/v1/claude_code/routines/%s/fire',
        'version' => '2026-10-21',
    ],

    'hubspot' => [
        'token' => env('APP_ENV') === 'production' ? env('HUBSPOT_API_TOKEN') : null,
        'base_url' => env('HUBSPOT_BASE_URL', 'https://api.hubapi.com'),
        'consent_property' => env('HUBSPOT_CONSENT_PROPERTY'),
        'service_property' => env('HUBSPOT_SERVICE_PROPERTY'),
    ],

    /*
    | Anthropic (Claude) — vision transcription of the handwritten F2F Trinity
    | "Examination Report" PDFs on /admin/results-scan. The app posts the PDF to
    | the Messages API and Claude returns the same candidates JSON the checker
    | grid already consumes (App\Services\ResultsScanTranscriber).
    |
    | `key` blank => the transcribe endpoint is disabled and returns a friendly
    |                error (staging/local/test run blank, like the HubSpot token).
    | `model` is env-overridable so the model can be updated without a deploy.
    */
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_SCAN_MODEL', 'claude-sonnet-5'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
    ],

    /*
    | Amazon Associates — the affiliate tag on every Amazon buy link in the Piece
    | Finder. This is the ONLY place the tag lives: the database and the seed
    | files store bare ASINs, and App\Support\AmazonLink builds each link.
    |
    | The authoritative value is the Associates welcome email (4 Aug 2026), NOT
    | the domain name. Changing it = edit here (or set the env var) and deploy.
    */
    'amazon' => [
        'associates_tag' => env('AMAZON_ASSOCIATES_TAG', 'musicexams-21'),
    ],

];
