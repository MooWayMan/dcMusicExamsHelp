<?php

use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\CommissionAccountController;
use App\Http\Controllers\CommissionSchemeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailImageController;
use App\Http\Controllers\EmailPreferencesController;
use App\Http\Controllers\PiecePlanController;
use App\Http\Controllers\SiteStatController;
use App\Http\Controllers\SyllabusController;
use App\Http\Controllers\TopTenController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\ThankYouController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::get('/robots.txt', function () {
    if (app()->environment('production')) {
        $body = "User-agent: *\n"
            ."Disallow: /admin\n"
            ."Disallow: /dashboard\n"
            ."Disallow: /settings\n"
            ."Disallow: /login\n"
            ."Disallow: /register\n"
            ."Disallow: /forgot-password\n"
            ."Disallow: /reset-password\n"
            ."\n"
            ."Sitemap: https://musicexams.help/sitemap.xml\n";
    } else {
        // Non-prod (local, staging, testing): block all crawlers entirely.
        $body = "User-agent: *\nDisallow: /\n";
    }

    return response($body, 200, ['Content-Type' => 'text/plain']);
})->name('robots');

/**
 * Sitemap — served via Laravel so we can guarantee the right
 * Content-Type and bypass any nginx/Cloudflare static-file quirks that
 * may have been blocking Google Search Console fetches.
 *
 * The XML source lives at resources/seo/sitemap.xml (deliberately NOT
 * in public/ — if it were, nginx would serve it directly and this route
 * would never fire). This route reads + re-serves it with the correct
 * application/xml Content-Type. Mirrors the /robots.txt pattern above.
 *
 * NOTE (9 Jun 2026): GSC still reports "Couldn't fetch" for this endpoint,
 * but this is NOT a Cloudflare/origin block — that theory was investigated
 * and DISPROVEN via a Laravel Cloud support ticket (~20 May): Cloudflare
 * served 47/47 requests from origin incl. a Verified Bot / Google Inspector
 * 200 OK, BingBot fetched the same XML fine (23 URLs), curl returns 200
 * application/xml. It's a Google-side/GSC cosmetic quirk on a young domain.
 * Do NOT chase Cloudflare, re-submit, or re-open a support ticket — all
 * dead ends. Indexing works via internal links + the /sitemap backstop.
 */
Route::get('/sitemap.xml', function () {
    $path = resource_path('seo/sitemap.xml');
    if (! file_exists($path)) {
        abort(404);
    }
    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('sitemap-xml');

/**
 * Human-readable HTML sitemap — internal-link backstop so any crawler that
 * hits the homepage can discover the whole site by following links. Linked
 * from the footer. Also useful for human visitors.
 * Added 18 May 2026 (originally to work around a suspected Cloudflare block
 * on /sitemap.xml — that block was later DISPROVEN, see the /sitemap.xml
 * note above; the page is still worth keeping for discovery + humans).
 */
Route::inertia('/sitemap', 'Sitemap')->name('sitemap');

Route::inertia('/search', 'Search')->name('search');
Route::inertia('/faq', 'Faq')->name('faq');
Route::inertia('/for-teachers', 'ForTeachers')->name('for-teachers');
Route::redirect('/for-teachers/faber-discounts', '/books', 301);
Route::inertia('/for-teachers/awards', 'TeacherAwards')->name('teacher-awards');
// Teacher commission scheme: the page and sign-up form, and the rules.
Route::get('/teacher-commission', [CommissionSchemeController::class, 'show'])->name('teacher-commission');
// The address people can remember, for adverts and saying out loud. 302, so it
// can point somewhere else later; utm_source shows who came in through it.
Route::get('/earn', fn (Request $request) => redirect()->route('teacher-commission', $request->query() ?: ['utm_source' => 'earn']))->name('earn');
Route::get('/teacher-commission/rules', [CommissionSchemeController::class, 'rules'])->name('teacher-commission.rules');
Route::get('/teacher-commission/dashboard/{member}', [CommissionAccountController::class, 'enter'])
    ->middleware('signed')
    ->name('teacher-commission.dashboard');
Route::get('/teacher-commission/password', [CommissionAccountController::class, 'create'])->name('teacher-commission.password');
Route::post('/teacher-commission/password', [CommissionAccountController::class, 'store'])
    ->middleware('throttle:10,1,teacher-commission.password.store')
    ->name('teacher-commission.password.store');
Route::inertia('/switch-to-centre-120', 'SwitchToCentre120')->name('switch-to-centre-120');
Route::inertia('/trinity-exam-information', 'TrinityExamInformation')->name('trinity-exam-information');
Route::inertia('/for-parents', 'ForParents')->name('for-parents');
Route::inertia('/for-students', 'ForStudents')->name('for-students');
Route::inertia('/books', 'Books')->name('books');
Route::get('/syllabus', [SyllabusController::class, 'index'])->name('syllabus');
Route::get('/top-ten', [TopTenController::class, 'index'])->name('top-ten');
Route::get('/recognition', ThankYouController::class)->name('recognition');
Route::inertia('/exam-guide', 'ExamGuide')->name('exam-guide');
Route::inertia('/exam-guide/ucas-points', 'ExamGuideUcas')->name('exam-guide.ucas');
Route::inertia('/exam-guide/what-to-expect', 'ExamGuideExpect')->name('exam-guide.expect');
Route::inertia('/exam-guide/digital-exams', 'ExamGuideDigital')->name('exam-guide.digital');
Route::inertia('/exam-guide/grades-explained', 'ExamGuideGrades')->name('exam-guide.grades');
Route::inertia('/exam-guide/syllabuses', 'ExamGuideSyllabuses')->name('exam-guide.syllabuses');
Route::inertia('/exam-guide/own-choice-songs', 'ExamGuideOwnChoice')->name('exam-guide.own-choice');
Route::inertia('/exam-guide/special-needs', 'ExamGuideSpecialNeeds')->name('exam-guide.special-needs');
Route::inertia('/exam-fees', 'ExamFees')->name('exam-fees');
/**
 * Short redirect targets for print QR codes (exam-day poster, thank-you card).
 * Keeping the QR pointed at a URL WE own means the destination can be repointed
 * later without reprinting, and the UTM tags let GA4 attribute each scan.
 * Returns 302 (not 301) so browsers never permanently cache the destination.
 * NEVER point these at a Trinity booking URL (project rule #3) — and a
 * Trinity-owned URL could change in the Aug 2026 digital migration, which
 * would silently break every printed code. Add new keys as more prints ship.
 */
Route::get('/go/{key}', function (string $key) {
    $targets = [
        'exam-day' => '/?utm_source=poster&utm_medium=print&utm_campaign=f2f_examday',
        'thank-you' => '/?utm_source=card&utm_medium=print&utm_campaign=f2f_thankyou',
    ];

    abort_unless(isset($targets[$key]), 404);

    return redirect($targets[$key]);
})->name('go');

Route::inertia('/contact', 'Contact')->name('contact');
Route::inertia('/incentives', 'Incentives')->name('incentives');
Route::inertia('/about', 'About')->name('about');
Route::inertia('/privacy', 'PrivacyPolicy')->name('privacy');
Route::inertia('/cookies', 'CookiePolicy')->name('cookies');
Route::inertia('/terms', 'TermsOfUse')->name('terms');

// Every throttle in this file has a NAME (its third part). Without one, Laravel
// counts all of a visitor's throttled requests together, so the page and button
// counter below used up the forms' five tries and "Join now" was refused
// (found 31 Dec 2026). ThrottleNamesTest guards it.

// Public form endpoints — rate-limited per IP to stop bot/email-bomb abuse.
// 5 submissions per minute is generous for a real human, hostile for bots.
// Each controller additionally honeypot-checks `website_url`: a hidden form
// field a real visitor never fills but bots routinely do. See dev-rules.md
// "Public forms" rule for the rationale.
Route::middleware('throttle:5,1,public-forms')->group(function () {
    Route::post('/subscribe', [SubscriberController::class, 'store'])->name('subscribe');
    // Lead magnet — captures name + email + optional marketing consent and
    // emails the Trinity Exam Checklist PDF. Distinct from /subscribe so the
    // existing newsletter forms keep working.
    Route::post('/lead-magnet/subscribe', [SubscriberController::class, 'leadMagnet'])->name('lead-magnet.subscribe');
    Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
    Route::post('/teacher-commission/join', [CommissionSchemeController::class, 'join'])->name('teacher-commission.join');
});

// Unsubscribe from a group email. The links are signed, so only the person sent
// one can use it. one-click is for the mail apps' own Unsubscribe button, which
// posts without a CSRF token (excused in bootstrap/app.php).
Route::middleware(['signed', 'throttle:60,1,group-email-choices'])
    ->whereIn('stream', ['news', 'updates'])
    ->group(function () {
        Route::get('/emails/{subscriber}/{stream}', [EmailPreferencesController::class, 'show'])->name('group-email-choices.show');
        Route::post('/emails/{subscriber}/{stream}', [EmailPreferencesController::class, 'update'])->name('group-email-choices.update');
        Route::post('/emails/{subscriber}/{stream}/unsubscribe', [EmailPreferencesController::class, 'oneClick'])->name('group-email-choices.one-click');
    });

// Pictures in group emails. No session or cookies, so they can be cached anywhere.
Route::get('/email-images/{image}', EmailImageController::class)
    ->withoutMiddleware('web')
    ->whereUuid('image')
    ->name('email-images.show');

// Anonymous page-open / button-press counter (App\Services\SiteStats).
// Stores daily totals only - no IP, browser, user id or cookie - so it
// needs no consent. Throttled so one visitor cannot inflate the numbers.
Route::post('/stats', [SiteStatController::class, 'store'])
    ->middleware('throttle:120,1,site-stats.store')
    ->name('site-stats.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Dated exports of the signed-in teacher's own candidates. Both stream
    // the file back rather than writing it to disk — these replaced the CSV
    // and report PDF that used to be bundled into the Quarter End ZIP.
    Route::get('dashboard/export/csv', [DashboardController::class, 'exportCsv'])
        ->middleware('throttle:20,1,dashboard.export.csv')
        ->name('dashboard.export.csv');
    Route::get('dashboard/export/pdf', [DashboardController::class, 'exportPdf'])
        ->middleware('throttle:20,1,dashboard.export.pdf')
        ->name('dashboard.export.pdf');

    // A teacher's own candidates' certificates: one, or every one in the
    // chosen dates as a ZIP. Like the exports, no contact in the URL — whose
    // candidates these are comes from the signed-in user.
    Route::get('dashboard/certificates/{entry}', [DashboardController::class, 'certificate'])
        ->middleware('throttle:60,1,dashboard.certificate')
        ->name('dashboard.certificate');
    Route::get('dashboard/certificates', [DashboardController::class, 'certificatesZip'])
        ->middleware('throttle:10,1,dashboard.certificates')
        ->name('dashboard.certificates');
    Route::get('dashboard/rewards/{year}/{quarter}/certificate', [\App\Http\Controllers\DashboardRewardsController::class, 'certificate'])
        ->whereNumber(['year', 'quarter'])
        ->middleware('throttle:20,1,dashboard.rewards.certificate')
        ->name('dashboard.rewards.certificate');

    Route::post('dashboard/link-request', [DashboardController::class, 'linkRequest'])
        ->name('dashboard.link-request');
    Route::post('dashboard/entries/{entry}/correction-request', [DashboardController::class, 'correctionRequest'])
        ->name('dashboard.correction-request');

    // Piece tracker — a teacher's plans for their pupils' next exams.
    // Controller enforces teacher / school admin / admin (403 otherwise).
    Route::get('dashboard/pieces', [PiecePlanController::class, 'index'])->name('piece-plans.index');
    Route::get('dashboard/pieces/syllabus', [PiecePlanController::class, 'syllabus'])
        ->middleware('throttle:120,1,piece-plans.syllabus')
        ->name('piece-plans.syllabus');
    Route::post('dashboard/pieces', [PiecePlanController::class, 'store'])->name('piece-plans.store');
    Route::put('dashboard/pieces/{plan}', [PiecePlanController::class, 'update'])->name('piece-plans.update');
    Route::delete('dashboard/pieces/{plan}', [PiecePlanController::class, 'destroy'])->name('piece-plans.destroy');
    Route::put('dashboard/pieces/{plan}/rating', [PiecePlanController::class, 'rate'])
        ->middleware('throttle:240,1,piece-plans.rate')
        ->name('piece-plans.rate');

    // Top Ten piece voting — controller enforces teacher/admin-only (403 otherwise).
    Route::post('/top-ten/vote', [TopTenController::class, 'vote'])
        ->middleware('throttle:30,1,top-ten.vote')
        ->name('top-ten.vote');
});

// Leave impersonation. Outside the admin middleware because the signed-in user
// is the non-admin being impersonated, and outside `verified` so an account
// whose email is changed meanwhile can never trap Paul in it.
Route::post('impersonate/leave', [ImpersonationController::class, 'leave'])
    ->middleware('auth')
    ->name('impersonate.leave');

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';