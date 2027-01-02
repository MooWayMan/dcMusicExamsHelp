<?php

// routes/admin.php

use App\Http\Controllers\Admin\AddressLabelController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CommissionMemberController;
use App\Http\Controllers\Admin\CommissionPaymentController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\ContactLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailListController;
use App\Http\Controllers\Admin\ExamEntryController;
use App\Http\Controllers\Admin\GroupEmailController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\MyTrinityBookersController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageMaintenanceController;
use App\Http\Controllers\Admin\PaymentDocumentController;
use App\Http\Controllers\Admin\PendingResultsController;
use App\Http\Controllers\Admin\QuarterComparisonController;
use App\Http\Controllers\Admin\QuarterEndController;
use App\Http\Controllers\Admin\PrizeController;
use App\Http\Controllers\Admin\QuickRepliesController;
use App\Http\Controllers\Admin\ReEntryPermitController;
use App\Http\Controllers\Admin\ReconciliationController;
use App\Http\Controllers\Admin\ResultsScanController;
use App\Http\Controllers\Admin\RoadmapController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SessionLogController;
use App\Http\Controllers\Admin\SitePicturesController;
use App\Http\Controllers\Admin\SiteStatsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\SuccessStoryController;
use App\Http\Controllers\Admin\TrinityStaffController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Contacts
        Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
        Route::get('contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::put('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
        Route::post('contacts/{contact}/merge', [ContactController::class, 'merge'])->name('contacts.merge');
        Route::post('contacts/{contact}/dismiss-duplicate', [ContactController::class, 'dismissDuplicate'])->name('contacts.dismiss-duplicate');
        // Read-only preview of the teacher dashboard AS this contact — renders
        // the same Dashboard.vue keyed off the contact, so Paul can verify a
        // teacher's reports before they've registered. Uses the non-admin
        // DashboardController (the teacher-facing one), fully qualified to
        // avoid the Admin\DashboardController import above.
        Route::get('contacts/{contact}/preview-dashboard', [\App\Http\Controllers\DashboardController::class, 'previewForContact'])
            ->name('contacts.preview-dashboard');

        // The preview's own download buttons. These are the ONLY export routes
        // that name a contact — the teacher-facing ones at /dashboard/export/*
        // derive the owner from the signed-in user and take no id at all. They
        // live inside this group so the admin middleware is what gates them.
        Route::get('contacts/{contact}/export/csv', [\App\Http\Controllers\DashboardController::class, 'exportCsvForContact'])
            ->name('contacts.export.csv');
        Route::get('contacts/{contact}/export/pdf', [\App\Http\Controllers\DashboardController::class, 'exportPdfForContact'])
            ->name('contacts.export.pdf');
        Route::get('contacts/{contact}/certificates/{entry}', [\App\Http\Controllers\DashboardController::class, 'certificateForContact'])
            ->name('contacts.certificate');
        Route::get('contacts/{contact}/certificates', [\App\Http\Controllers\DashboardController::class, 'certificatesZipForContact'])
            ->name('contacts.certificates');
        Route::get('contacts/{contact}/rewards/{year}/{quarter}/certificate', [\App\Http\Controllers\DashboardRewardsController::class, 'certificateForContact'])
            ->whereNumber(['year', 'quarter'])
            ->name('contacts.rewards.certificate');

        Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');

        // Users — registered accounts (auth side, not the wider exam_contacts list)
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');

        // Impersonation — admin "Login as user" so Paul can verify what real
        // teachers/parents see on their dashboard. Pair with the leave route
        // in routes/web.php (which lives outside the admin middleware so the
        // impersonated, non-admin user can use it to switch back).
        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])
            ->name('users.impersonate');

        // Subscribers — newsletter + lead-magnet sign-ups (separate from users)
        Route::get('subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');

        // Emails: one email to many people, sent through our own Gmail
        Route::get('emails', [GroupEmailController::class, 'index'])->name('emails.index');
        Route::post('emails', [GroupEmailController::class, 'store'])->name('emails.store');
        Route::post('emails/image', [GroupEmailController::class, 'image'])->name('emails.image');
        Route::get('emails/{email}', [GroupEmailController::class, 'show'])->name('emails.show');
        Route::get('emails/{email}/edit', [GroupEmailController::class, 'edit'])->name('emails.edit');
        Route::put('emails/{email}', [GroupEmailController::class, 'update'])->name('emails.update');
        Route::delete('emails/{email}', [GroupEmailController::class, 'destroy'])->name('emails.destroy');
        Route::post('emails/{email}/template', [GroupEmailController::class, 'saveTemplate'])->name('emails.template');
        Route::post('emails/{email}/test', [GroupEmailController::class, 'test'])->name('emails.test');
        Route::post('emails/{email}/start', [GroupEmailController::class, 'start'])->name('emails.start');
        Route::post('emails/{email}/batch', [GroupEmailController::class, 'sendBatch'])->name('emails.batch');
        Route::post('emails/{email}/stop', [GroupEmailController::class, 'stop'])->name('emails.stop');

        // Who can be emailed, lists made by hand, and addresses that don't work
        Route::get('email-lists', [EmailListController::class, 'index'])->name('email-lists.index');
        Route::post('email-lists', [EmailListController::class, 'store'])->name('email-lists.store');
        Route::post('email-lists/block', [EmailListController::class, 'block'])->name('email-lists.block');
        Route::post('email-lists/unblock/{subscriber}', [EmailListController::class, 'unblock'])->name('email-lists.unblock');
        Route::post('email-lists/add', [EmailListController::class, 'add'])->name('email-lists.add');
        Route::post('email-lists/said-yes/contact/{contact}', [EmailListController::class, 'contactSaidYes'])->name('email-lists.contact-said-yes');
        Route::post('email-lists/said-yes/{subscriber}', [EmailListController::class, 'saidYes'])->name('email-lists.said-yes');
        Route::post('email-lists/said-no/{subscriber}', [EmailListController::class, 'saidNo'])->name('email-lists.said-no');
        Route::delete('email-lists/said-yes/{subscriber}', [EmailListController::class, 'undoSaidYes'])->name('email-lists.undo-said-yes');
        Route::post('email-lists/hubspot', [EmailListController::class, 'hubspot'])->name('email-lists.hubspot');
        Route::put('email-lists/{emailList}', [EmailListController::class, 'update'])->name('email-lists.update');
        Route::delete('email-lists/{emailList}', [EmailListController::class, 'destroy'])->name('email-lists.destroy');

        // Commission scheme: the pay list, entries to check, and who has joined
        Route::get('commission-members', [CommissionMemberController::class, 'index'])->name('commission-members.index');
        Route::post('commission-payments', [CommissionPaymentController::class, 'store'])->name('commission-payments.store');
        Route::delete('commission-payments/{commissionPayment}', [CommissionPaymentController::class, 'destroy'])->name('commission-payments.destroy');
        Route::put('commission-entries/{examEntry}', [CommissionPaymentController::class, 'decide'])->name('commission-entries.decide');

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Contact logs for any contact
        Route::post('contacts/{contact}/contact-logs', [ContactLogController::class, 'store'])->name('contacts.contact-logs.store');
        Route::delete('contacts/{contact}/contact-logs/{contactLog}', [ContactLogController::class, 'destroy'])->name('contacts.contact-logs.destroy');

        // Schools CRUD
        Route::resource('schools', SchoolController::class);

        // Orders — manual entry form (Trinity has no bulk export)
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::post('orders/{order}/mytrinity-bookers/preview', [MyTrinityBookersController::class, 'preview'])->name('orders.mytrinity-bookers.preview');
        Route::post('orders/{order}/mytrinity-bookers/apply', [MyTrinityBookersController::class, 'apply'])->name('orders.mytrinity-bookers.apply');

        // Pending Results — candidates awaiting exam scores
        Route::get('pending-results', [PendingResultsController::class, 'index'])->name('pending-results.index');

        // Quarter Comparison — side-by-side quarterly performance
        Route::get('quarter-comparison', [QuarterComparisonController::class, 'index'])->name('quarter-comparison.index');

        // Site stats - the app's own anonymous page-open / button-press counts
        Route::get('site-stats', [SiteStatsController::class, 'index'])->name('site-stats.index');

        // Exam Entries — imported raw candidate/result data
        Route::get('exam-entries', [ExamEntryController::class, 'index'])->name('exam-entries.index');
        Route::put('exam-entries/{examEntry}', [ExamEntryController::class, 'update'])->name('exam-entries.update');

        // Students (read-only — managed via teacher profiles)
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');

        // Tasks — launch checklist and ongoing task management
        Route::resource('tasks', TaskController::class)->except(['show']);
        Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
        Route::patch('tasks/{task}/notes', [TaskController::class, 'updateNotes'])->name('tasks.notes');

        // Imports — Trinity CSV exports → Orders + Exam Entries
        Route::get('imports', [ImportController::class, 'index'])->name('imports.index');
        Route::post('imports/preview-orders', [ImportController::class, 'previewOrders'])->name('imports.preview-orders');
        Route::post('imports/commit-orders', [ImportController::class, 'commitOrders'])->name('imports.commit-orders');
        Route::post('imports/preview-candidate', [ImportController::class, 'previewCandidate'])->name('imports.preview-candidate');
        Route::post('imports/commit-candidate', [ImportController::class, 'commitCandidate'])->name('imports.commit-candidate');
        Route::post('imports/preview-enrolment-list', [ImportController::class, 'previewEnrolmentList'])->name('imports.preview-enrolment-list');
        Route::post('imports/commit-enrolment-list', [ImportController::class, 'commitEnrolmentList'])->name('imports.commit-enrolment-list');
        Route::post('imports/preview-folder', [ImportController::class, 'previewFolder'])->name('imports.preview-folder');
        Route::post('imports/commit-folder', [ImportController::class, 'commitFolder'])->name('imports.commit-folder');

        // Reconciliation — drop a Trinity remittance PDF → mark orders commission-paid
        Route::get('re-entry-permits', [ReEntryPermitController::class, 'index'])->name('re-entry-permits.index');
        Route::post('re-entry-permits/preview', [ReEntryPermitController::class, 'preview'])->name('re-entry-permits.preview');
        Route::post('re-entry-permits/commit', [ReEntryPermitController::class, 'commit'])->name('re-entry-permits.commit');

        Route::get('reconciliation', [ReconciliationController::class, 'index'])->name('reconciliation.index');
        Route::post('reconciliation/preview', [ReconciliationController::class, 'preview'])->name('reconciliation.preview');
        Route::post('reconciliation/commit', [ReconciliationController::class, 'commit'])->name('reconciliation.commit');

        // Payment documents — payment advices (venue rent, stewards) and receipts
        // (exam fees paid to Paul). Documents only: no effect on commission.
        Route::get('payment-documents', [PaymentDocumentController::class, 'index'])->name('payment-documents.index');
        Route::get('payment-documents/create', [PaymentDocumentController::class, 'create'])->name('payment-documents.create');
        Route::post('payment-documents', [PaymentDocumentController::class, 'store'])->name('payment-documents.store');
        Route::post('payment-documents/preview', [PaymentDocumentController::class, 'preview'])->name('payment-documents.preview');
        Route::get('payment-documents/preview/{token}', [PaymentDocumentController::class, 'showPreview'])->name('payment-documents.preview.show');
        Route::get('payment-documents/order-lines/{order}', [PaymentDocumentController::class, 'orderLines'])->name('payment-documents.order-lines');
        Route::get('payment-documents/{paymentDocument}/edit', [PaymentDocumentController::class, 'edit'])->name('payment-documents.edit');
        Route::put('payment-documents/{paymentDocument}', [PaymentDocumentController::class, 'update'])->name('payment-documents.update');
        Route::delete('payment-documents/{paymentDocument}', [PaymentDocumentController::class, 'destroy'])->name('payment-documents.destroy');
        Route::get('payment-documents/{paymentDocument}/pdf', [PaymentDocumentController::class, 'pdf'])->name('payment-documents.pdf');

        // Address Labels — turn Trinity's messy 8-up label PDFs/CSV into a
        // clean, de-duplicated, print-ready Avery L7173 10-up sheet.
        Route::get('labels', [AddressLabelController::class, 'index'])->name('labels.index');
        Route::post('labels/preview', [AddressLabelController::class, 'preview'])->name('labels.preview');
        Route::post('labels/pdf', [AddressLabelController::class, 'pdf'])->name('labels.pdf');

        // Results Scan — check handwritten F2F exam-report scans (sum vs
        // examiner total, max bounds, band) then fill verified results onto
        // the matching exam entries.
        Route::get('results-scan', [ResultsScanController::class, 'index'])->name('results-scan.index');
        Route::post('results-scan/transcribe', [ResultsScanController::class, 'transcribe'])->name('results-scan.transcribe');
        Route::get('results-scan/transcribe/{token}', [ResultsScanController::class, 'reading'])->whereUuid('token')->name('results-scan.reading');
        Route::post('results-scan/preview', [ResultsScanController::class, 'preview'])->name('results-scan.preview');
        Route::post('results-scan/commit', [ResultsScanController::class, 'commit'])->name('results-scan.commit');

        // Quarter End — step-by-step workflow for sending certs, badges and emails
        Route::get('quarter-end', [QuarterEndController::class, 'index'])->name('quarter-end.index');
        Route::post('quarter-end/draw', [QuarterEndController::class, 'runDraw'])->name('quarter-end.draw');
        Route::post('quarter-end/mark-sent', [QuarterEndController::class, 'markSent'])->name('quarter-end.mark-sent');
        Route::post('quarter-end/publish-top-scorers', [QuarterEndController::class, 'publishTopScorers'])->name('quarter-end.publish-top-scorers');
        Route::post('quarter-end/toggle-workflow', [QuarterEndController::class, 'toggleWorkflow'])->name('quarter-end.toggle-workflow');
        Route::get('prizes', [PrizeController::class, 'index'])->name('prizes.index');
        Route::post('prizes/choice', [PrizeController::class, 'choice'])->name('prizes.choice');
        Route::get('award-winners', [PrizeController::class, 'winners'])->name('award-winners.index');

        // Certificates — generate personalised certificates
        Route::get('certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::post('certificates/student', [CertificateController::class, 'generateStudent'])->name('certificates.generate-student');
        Route::post('certificates/teacher', [CertificateController::class, 'generateTeacher'])->name('certificates.generate-teacher');
        Route::post('certificates/batch/start', [CertificateController::class, 'batchStart'])->name('certificates.batch.start');
        Route::post('certificates/batch/step', [CertificateController::class, 'batchStep'])->name('certificates.batch.step');
        Route::post('certificates/batch/finish', [CertificateController::class, 'batchFinish'])->name('certificates.batch.finish');
        Route::post('certificates/top-scorers', [CertificateController::class, 'generateTopScorers'])->name('certificates.top-scorers');
        Route::post('certificates/mark-sent', [CertificateController::class, 'markSent'])->name('certificates.mark-sent');
        Route::post('certificates/unmark-sent', [CertificateController::class, 'unmarkSent'])->name('certificates.unmark-sent');
        Route::post('certificates/batch-by-entries', [CertificateController::class, 'batchByEntries'])->name('certificates.batch-by-entries');
        Route::get('certificates/download/{filename}', [CertificateController::class, 'downloadZip'])
            ->name('certificates.download')
            ->where('filename', '.*');

        // Roadmap — visual project roadmap
        Route::get('roadmap', [RoadmapController::class, 'index'])->name('roadmap');

        // Quick Replies — phone-friendly template bank for inbound enquiries
        Route::get('quick-replies', [QuickRepliesController::class, 'index'])->name('quick-replies.index');

        // Trinity Team: who does what at Trinity, kept up to date by hand
        Route::resource('trinity-team', TrinityStaffController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['trinity-team' => 'trinityStaff']);

        // Pictures: every one the site uses, and where
        Route::get('pictures', SitePicturesController::class)->name('pictures');

        // Success Stories: who is on the public page, and what it says
        Route::resource('success-stories', SuccessStoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['success-stories' => 'successStory']);
        Route::patch('success-stories/{successStory}/{action}', [SuccessStoryController::class, 'act'])
            ->whereIn('action', SuccessStoryController::ACTIONS)
            ->name('success-stories.act');

        // Session Logs — daily hours tracking
        Route::get('session-logs', [SessionLogController::class, 'index'])->name('session-logs.index');
        Route::post('session-logs', [SessionLogController::class, 'store'])->name('session-logs.store');
        Route::put('session-logs/{sessionLog}', [SessionLogController::class, 'update'])->name('session-logs.update');
        Route::delete('session-logs/{sessionLog}', [SessionLogController::class, 'destroy'])->name('session-logs.destroy');

        // Page Maintenance — per-page toggle for data-heavy pages
        Route::get('page-maintenance', [PageMaintenanceController::class, 'index'])->name('page-maintenance.index');
        Route::patch('page-maintenance/{page}/toggle', [PageMaintenanceController::class, 'toggle'])->name('page-maintenance.toggle');
        Route::patch('page-maintenance/{page}/message', [PageMaintenanceController::class, 'updateMessage'])->name('page-maintenance.message');
    });