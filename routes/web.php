<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ApplicationAdminController;
use App\Http\Controllers\Admin\CmsDashboardController;
use App\Http\Controllers\Admin\ContentReportController;
use App\Http\Controllers\Admin\EditorialController;
use App\Http\Controllers\Admin\FinanceAdminController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\MemberAndDocumentAdminController;
use App\Http\Controllers\Admin\OperationsAdminController;
use App\Http\Controllers\Admin\ResourceReviewController;
use App\Http\Controllers\Admin\SiteLayoutController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Member\KnowledgeController;
use App\Http\Controllers\Member\MemberPortalController;
use App\Http\Controllers\Payment\PaymentController;
use App\Http\Controllers\PublicSite\PublicSiteController;
use App\Http\Controllers\SecureFileController;
use App\Http\Middleware\EditorialTransaction;
use Illuminate\Support\Facades\Route;

// ============================================================================
// 1. PUBLIC WEBSITE & SEO
// ============================================================================
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/membership', [PublicSiteController::class, 'membership'])->name('membership.info');
Route::get('/apply', [PublicSiteController::class, 'applyRedirect'])->name('membership.apply');
Route::get('/membership/application-form.pdf', [PublicSiteController::class, 'downloadBlankApplicationForm'])->name('membership.form.download');
Route::get('/directory', [PublicSiteController::class, 'directory'])->name('directory.index');
Route::get('/directory/{member}', [PublicSiteController::class, 'directoryShow'])->name('directory.show');
Route::post('/directory/{member}/enquiry', [PublicSiteController::class, 'directoryEnquiry'])
    ->middleware('throttle:contact')->name('directory.enquiry');

Route::middleware('throttle:verification')->group(function () {
    Route::get('/verify', [PublicSiteController::class, 'verifyIndex'])->name('verify.index');
    Route::get('/verify/{token}', [PublicSiteController::class, 'verifyToken'])->name('verify.token');
});

Route::get('/training', [PublicSiteController::class, 'trainingIndex'])->name('training.index');
Route::get('/training/{slug}', [PublicSiteController::class, 'trainingShow'])->name('training.show');
Route::post('/training/{programme}/register', [PublicSiteController::class, 'trainingRegister'])->name('training.register');

Route::get('/media/files/{media}', [MediaLibraryController::class, 'file'])->middleware(['active.user', '2fa'])->name('media.file');
Route::get('/resources', [PublicSiteController::class, 'resourcesIndex'])->middleware(['active.user', '2fa'])->name('resources.index');
Route::get('/resources/{slug}', [PublicSiteController::class, 'resourceShow'])->middleware(['active.user', '2fa'])->name('resources.show');
Route::get('/resources/{slug}/download', [PublicSiteController::class, 'resourceDownload'])->middleware(['active.user', '2fa'])->name('resources.download');

Route::get('/news', [PublicSiteController::class, 'newsIndex'])->name('news.index');
Route::get('/news/{slug}', [PublicSiteController::class, 'newsShow'])->name('news.show');

Route::get('/announcements/{id}/file',[PublicSiteController::class,'noticeFile'])->whereNumber('id')->middleware(['active.user','2fa'])->name('notice.file');
Route::get('/gallery', [PublicSiteController::class, 'gallery'])->name('gallery.index');
Route::get('/partners', [PublicSiteController::class, 'partners'])->name('partners.index');
Route::get('/welfare', [PublicSiteController::class, 'welfareInfo'])->name('welfare.public');

Route::get('/contact', [PublicSiteController::class, 'contactShow'])->name('contact.show');
Route::post('/contact', [PublicSiteController::class, 'contactStore'])
    ->middleware('throttle:contact')->name('contact.store');

Route::get('/p/{slug}', [PublicSiteController::class, 'pageShow'])->name('page.show');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');

// ============================================================================
// 2. PAYMENT WEBHOOKS (Signed, CSRF-Exempt)
// ============================================================================
Route::post('/webhooks/paystack', [PaymentController::class, 'paystackWebhook'])->name('webhooks.paystack');
Route::post('/webhooks/flutterwave', [PaymentController::class, 'flutterwaveWebhook'])->name('webhooks.flutterwave');

// ============================================================================
// 3. AUTHENTICATION, EMAIL VERIFICATION & 2FA
// ============================================================================
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Email Verification
    Route::get('/email/verify', [AuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')->name('verification.send');

    // Two-Factor Challenge (reachable while awaiting 2FA verification)
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])
        ->middleware('throttle:10,1')->name('two-factor.challenge.verify');

    // Account Security & Sensitive Operations (protected by active 2FA session guard + throttling)
    Route::middleware('2fa')->group(function () {
        Route::get('/account/security', [TwoFactorController::class, 'showSecurity'])->name('account.security');
        Route::post('/account/security/2fa/begin', [TwoFactorController::class, 'beginEnrollment'])
            ->middleware('throttle:6,1')->name('two-factor.begin');
        Route::post('/account/security/2fa/confirm', [TwoFactorController::class, 'confirmEnrollment'])
            ->middleware('throttle:6,1')->name('two-factor.confirm');
        Route::post('/account/security/2fa/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])
            ->middleware('throttle:6,1')->name('two-factor.recovery-codes');
        Route::post('/account/security/2fa/disable', [TwoFactorController::class, 'disable'])
            ->middleware('throttle:6,1')->name('two-factor.disable');
        Route::post('/account/security/password', [TwoFactorController::class, 'updatePassword'])
            ->middleware('throttle:6,1')->name('account.password.update');
        Route::post('/account/security/profile', [TwoFactorController::class, 'updateProfile'])
            ->middleware('throttle:10,1')->name('account.profile.update');
        Route::get('/account/security/data-export', [TwoFactorController::class, 'exportPersonalData'])
            ->middleware('throttle:5,1')->name('account.data-export');
        Route::post('/account/security/data-export', [TwoFactorController::class, 'exportPersonalData'])
            ->middleware('throttle:5,1')->name('account.data-export.post');
    });
});

// ============================================================================
// 4. PROTECTED PRIVATE FILE DOWNLOADS (Policy Enforced)
// ============================================================================
Route::middleware(['auth', 'active.user', '2fa'])->prefix('files/private')->name('files.private.')->group(function () {
    Route::get('/application-document/{document}', [SecureFileController::class, 'applicationDocument'])->name('application-doc');
    Route::get('/payment-evidence/{payment}', [SecureFileController::class, 'paymentEvidence'])->name('payment-evidence');
    Route::get('/endorsement-document/{endorsement}', [SecureFileController::class, 'endorsementDocument'])->name('endorsement-doc');
    Route::get('/welfare-document/{case}', [SecureFileController::class, 'welfareDocument'])->name('welfare-doc');
});

// ============================================================================
// 5. MEMBER & APPLICANT PORTAL (Verified Email + Active Account + 2FA)
// ============================================================================
Route::middleware(['auth', 'active.user', 'verified', '2fa'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('member.dashboard'))->name('dashboard');

    Route::prefix('member')->name('member.')->group(function () {
        Route::get('/dashboard', [MemberPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/application-form', [MemberPortalController::class, 'openApplicationForm'])->name('application.form');
        Route::post('/application/start', [MemberPortalController::class, 'startApplication'])->name('application.start');
        Route::get('/application/{application}', [MemberPortalController::class, 'showApplicationForm'])->name('application.show');
        Route::get('/application/{application}/form.pdf', [MemberPortalController::class, 'downloadApplicationFormPdf'])->name('application.pdf');
        Route::post('/application/{application}/draft', [MemberPortalController::class, 'saveApplicationDraft'])->name('application.draft');
        Route::post('/application/{application}/autosave', [MemberPortalController::class, 'autosaveApplicationDraft'])
            ->middleware('throttle:60,1')->name('application.autosave');
        Route::post('/application/{application}/documents', [MemberPortalController::class, 'uploadDocument'])->name('application.documents.upload');
        Route::delete('/application/{application}/documents/{document}', [MemberPortalController::class, 'deleteDocument'])->name('application.documents.delete');
        Route::post('/application/{application}/submit', [MemberPortalController::class, 'submitApplication'])->name('application.submit');
        Route::post('/application/{application}/withdraw', [MemberPortalController::class, 'withdrawApplication'])->name('application.withdraw');

        Route::get('/invoices', [MemberPortalController::class, 'invoices'])->name('invoices.index');
        Route::get('/receipts/{receipt}/download', [MemberPortalController::class, 'downloadReceipt'])->name('receipts.download');

        Route::get('/notifications', [MemberPortalController::class, 'notificationsIndex'])->name('notifications.index');
        Route::post('/notifications/read', [MemberPortalController::class, 'markNotificationsRead'])->name('notifications.read');
        Route::post('/notifications/{notification}/read', [MemberPortalController::class, 'markSingleNotificationRead'])->name('notifications.read-one');
        Route::post('/notifications/preferences', [MemberPortalController::class, 'updateNotificationPreferences'])->name('notifications.preferences');

        Route::get('/support', [MemberPortalController::class, 'supportIndex'])->name('support.index');
        Route::post('/support', [MemberPortalController::class, 'storeSupportTicket'])->name('support.store');

        // Active Registered Members Only
        Route::middleware('active.member')->group(function () {
            Route::post('/knowledge/{resource}/bookmark', [KnowledgeController::class, 'bookmark'])->name('knowledge.bookmark');
            Route::get('/documents', [MemberPortalController::class, 'documents'])->name('documents.index');
            Route::get('/certificates/{certificate}/preview', [MemberPortalController::class, 'previewCertificate'])->name('certificates.preview');
            Route::get('/certificates/{certificate}/download', [MemberPortalController::class, 'downloadCertificate'])->name('certificates.download');
            Route::get('/id-cards/{card}/download', [MemberPortalController::class, 'downloadIdCard'])->name('id-cards.download');
            Route::get('/id-cards/{card}/image', [MemberPortalController::class, 'downloadIdCardImage'])->name('id-cards.image');

            Route::get('/directory', [MemberPortalController::class, 'editDirectory'])->name('directory.edit');
            Route::post('/directory', [MemberPortalController::class, 'updateDirectory'])->name('directory.update');

            Route::get('/training', [MemberPortalController::class, 'trainingIndex'])->name('training.index');
            Route::get('/training/certificate/{registration}', [MemberPortalController::class, 'downloadTrainingCertificate'])->name('training.certificate');

            Route::get('/welfare', [MemberPortalController::class, 'welfareIndex'])->name('welfare.index');
            Route::post('/welfare', [MemberPortalController::class, 'storeWelfare'])->name('welfare.store');
        });
    });

    // Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::post('/invoices/{invoice}/online', [PaymentController::class, 'initiateOnline'])->name('online');
        Route::post('/invoices/{invoice}/manual', [PaymentController::class, 'submitManual'])->name('manual');
        Route::get('/sandbox/{reference}', [PaymentController::class, 'sandboxCheckout'])->name('sandbox.checkout');
        Route::post('/sandbox/{reference}/complete', [PaymentController::class, 'sandboxComplete'])->name('sandbox.complete');
        Route::get('/callback/{provider}', [PaymentController::class, 'callback'])->name('callback');
    });
});

// ============================================================================
// 6. ADMINISTRATIVE & EXECUTIVE PORTAL
// ============================================================================
Route::middleware(['auth', 'active.user', 'verified', '2fa', 'permission:admin.access'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports/members.csv', [AdminDashboardController::class, 'exportMembersCsv'])->name('reports.members.csv');

        // Applications, Endorsements, Council Decisions & Honorary Conferrals
        Route::get('/applications', [ApplicationAdminController::class, 'index'])->name('applications.index');
        Route::get('/applications/export.csv', [ApplicationAdminController::class, 'exportCsv'])->name('applications.export.csv');
        Route::get('/applications/{application}', [ApplicationAdminController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/form.pdf', [ApplicationAdminController::class, 'downloadApplicationFormPdf'])->name('applications.pdf');
        Route::post('/applications/{application}/issue-form', [ApplicationAdminController::class, 'issueForm'])->name('applications.issue-form');
        Route::post('/applications/{application}/screen', [ApplicationAdminController::class, 'screen'])->name('applications.screen');
        Route::post('/applications/{application}/endorse', [ApplicationAdminController::class, 'endorse'])->name('applications.endorse');
        Route::post('/applications/{application}/council-decision', [ApplicationAdminController::class, 'recordCouncilDecision'])->name('applications.council-decision');
        Route::post('/applications/{application}/honorary-conferral', [ApplicationAdminController::class, 'recordHonoraryConferral'])->name('applications.honorary-conferral');

        Route::get('/honorary', [ApplicationAdminController::class, 'honoraryIndex'])->name('honorary.index');
        Route::post('/honorary', [ApplicationAdminController::class, 'storeHonoraryNomination'])->name('honorary.store');

        // Finance & Payments
        Route::get('/finance', [FinanceAdminController::class, 'index'])->name('finance.index');
        Route::post('/finance/payments/{payment}/approve', [FinanceAdminController::class, 'approveManual'])->name('finance.payments.approve');
        Route::post('/finance/payments/{payment}/reject', [FinanceAdminController::class, 'rejectManual'])->name('finance.payments.reject');
        Route::post('/finance/payments/{payment}/adjustment', [FinanceAdminController::class, 'createAdjustment'])->name('finance.payments.adjustment');
        Route::post('/finance/fee-schedules/{category}', [FinanceAdminController::class, 'updateFeeSchedule'])->name('finance.fee-schedules.update');
        Route::post('/finance/bank-details', [FinanceAdminController::class, 'updateBankDetails'])->name('finance.bank-details.update');
        Route::get('/finance/export.csv', [FinanceAdminController::class, 'exportCsv'])->name('finance.export.csv');

        // Members, Directory & Certificates
        Route::get('/members', [MemberAndDocumentAdminController::class, 'membersIndex'])->name('members.index');
        Route::post('/members/{member}/status', [MemberAndDocumentAdminController::class, 'changeMemberStatus'])->name('members.status');

        Route::get('/directory', [MemberAndDocumentAdminController::class, 'directoryIndex'])->name('directory.index');
        Route::post('/directory/{listing}/moderate', [MemberAndDocumentAdminController::class, 'moderateDirectory'])->name('directory.moderate');

        Route::get('/certificates', [MemberAndDocumentAdminController::class, 'certificatesIndex'])->name('certificates.index');
        Route::get('/certificates/letterhead/preview', [MemberAndDocumentAdminController::class, 'previewLetterhead'])->name('certificates.letterhead');
        Route::get('/certificates/templates/{template}/preview', [MemberAndDocumentAdminController::class, 'previewTemplate'])->name('certificates.templates.preview');
        Route::post('/certificates/templates', [MemberAndDocumentAdminController::class, 'storeTemplate'])->name('certificates.templates.store');
        Route::post('/certificates/templates/{template}/upload', [MemberAndDocumentAdminController::class, 'uploadTemplateAssets'])->name('certificates.templates.upload');
        Route::post('/certificates/templates/{template}/approve', [MemberAndDocumentAdminController::class, 'approveTemplate'])->name('certificates.templates.approve');
        Route::post('/certificates/signatories', [MemberAndDocumentAdminController::class, 'storeSignatory'])->name('certificates.signatories.store');
        Route::post('/certificates/signatories/{signatory}/update', [MemberAndDocumentAdminController::class, 'updateSignatory'])->name('certificates.signatories.update');
        Route::post('/certificates/signatories/{signatory}/toggle', [MemberAndDocumentAdminController::class, 'toggleSignatoryActive'])->name('certificates.signatories.toggle');
        Route::post('/certificates/signatories/{signatory}/approve', [MemberAndDocumentAdminController::class, 'approveSignatory'])->name('certificates.signatories.approve');
        Route::post('/certificates/members/{member}/issue', [MemberAndDocumentAdminController::class, 'issueDocuments'])->name('certificates.members.issue');
        Route::get('/certificates/{certificate}/preview', [MemberAndDocumentAdminController::class, 'previewCertificate'])->name('certificates.preview');
        Route::post('/certificates/{certificate}/revoke', [MemberAndDocumentAdminController::class, 'revokeCertificate'])->name('certificates.revoke');

        // Training, Resources, Partners, Welfare, CMS
        Route::get('/training', [OperationsAdminController::class, 'trainingIndex'])->name('training.index');
        Route::post('/training', [OperationsAdminController::class, 'storeTraining'])->name('training.store');
        Route::post('/training/{programme}/delete', [OperationsAdminController::class, 'softDeleteTraining'])->name('training.delete');
        Route::post('/training/{id}/restore', [OperationsAdminController::class, 'restoreTraining'])->whereNumber('id')->name('training.restore');
        Route::get('/training/{programme}/registrations', [OperationsAdminController::class, 'trainingRegistrations'])->name('training.registrations');
        Route::post('/training/registrations/{registration}/attend', [OperationsAdminController::class, 'markAttendance'])->name('training.attend');
        Route::get('/training/{programme}/export.csv', [OperationsAdminController::class, 'exportTrainingAttendanceCsv'])->name('training.export.csv');

        Route::get('/resources', [OperationsAdminController::class, 'resourcesIndex'])->name('resources.index');
        Route::post('/resources', [OperationsAdminController::class, 'storeResource'])->name('resources.store');
        Route::controller(ResourceReviewController::class)->group(function () {
            Route::post('/resources/review-settings', 'policy')->name('resources.policy');
            Route::post('/resources/categories/{category}', 'updateCategory')->name('resources.category.update');
            Route::post('/resources/categories', 'category')->name('resources.category');
            Route::get('/resources/{resource}/review', 'show')->name('resources.review');
            Route::post('/resources/{resource}/approve', 'decide')->name('resources.approve');
            Route::post('/resources/{resource}/workflow/{decision}', 'decide')->whereIn('decision', ['edit', 'submit', 'correct', 'reject', 'archive', 'withdraw', 'supersede'])->name('resources.decide');
        });

        Route::get('/partners', [OperationsAdminController::class, 'partnersIndex'])->name('partners.index');
        Route::post('/partners', [OperationsAdminController::class, 'storePartner'])->name('partners.store');
        Route::post('/partners/{partner}/approve', [OperationsAdminController::class, 'approvePartner'])->name('partners.approve');
        Route::post('/partners/{partner}/activities', [OperationsAdminController::class, 'storePartnerActivity'])->name('partners.activities.store');

        Route::get('/welfare', [OperationsAdminController::class, 'welfareIndex'])->name('welfare.index');
        Route::post('/welfare/{case}/review', [OperationsAdminController::class, 'reviewWelfare'])->name('welfare.review');
        Route::post('/welfare/{case}/disburse', [OperationsAdminController::class, 'disburseWelfare'])->name('welfare.disburse');

        Route::post('/cms/defaults',[EditorialController::class,'defaults'])->name('cms.defaults');
        Route::post('/cms/bulk/{kind}', [EditorialController::class,'bulk'])->name('cms.bulk');
        Route::get('/cms/history/{kind}/{id}', [EditorialController::class, 'history'])->whereNumber('id')->name('cms.history');
        Route::post('/cms/history/{kind}/{id}/{operation}', [EditorialController::class, 'change'])->whereNumber('id')->name('cms.change');
        Route::middleware('permission:cms.manage|cms.layout.manage')->controller(SiteLayoutController::class)->group(function () {
            Route::get('/cms/layout', 'edit')->name('cms.layout');
            Route::get('/cms/layout/preview', 'preview')->name('cms.layout.preview');
            Route::post('/cms/layout', 'save')->name('cms.layout.save');
        });
        Route::get('/cms/report', ContentReportController::class)->name('cms.report');
        Route::get('/cms/overview', CmsDashboardController::class)->name('cms.overview');
        Route::get('/cms', [OperationsAdminController::class, 'cmsIndex'])->name('cms.index');
        Route::post('/cms/posts', [OperationsAdminController::class, 'storePost'])->middleware(EditorialTransaction::class)->name('cms.posts.store');
        Route::post('/cms/posts/{post}/update', [OperationsAdminController::class, 'updatePost'])->middleware(EditorialTransaction::class)->name('cms.posts.update');
        Route::get('/cms/posts/{post}/preview', [OperationsAdminController::class, 'previewPost'])->name('cms.posts.preview');
        Route::post('/cms/posts/{post}/publish', [OperationsAdminController::class, 'publishPost'])->middleware(EditorialTransaction::class)->name('cms.posts.publish');
        Route::post('/cms/posts/{post}/unpublish', [OperationsAdminController::class, 'unpublishPost'])->middleware(EditorialTransaction::class)->name('cms.posts.unpublish');
        Route::post('/cms/posts/{post}/archive', [OperationsAdminController::class, 'archivePost'])->middleware(EditorialTransaction::class)->name('cms.posts.archive');
        Route::post('/cms/posts/{post}/delete', [OperationsAdminController::class, 'softDeletePost'])->middleware(EditorialTransaction::class)->name('cms.posts.delete');

        Route::post('/cms/pages', [OperationsAdminController::class, 'storePage'])->middleware(EditorialTransaction::class)->name('cms.pages.store');
        Route::get('/cms/pages/{page}/edit', [OperationsAdminController::class, 'editPage'])->name('cms.pages.edit');
        Route::post('/cms/pages/{page}/update', [OperationsAdminController::class, 'updatePage'])->middleware(EditorialTransaction::class)->name('cms.pages.update');
        Route::get('/cms/pages/{page}/preview', [OperationsAdminController::class, 'previewPage'])->name('cms.pages.preview');
        Route::post('/cms/pages/{page}/publish', [OperationsAdminController::class, 'publishPage'])->middleware(EditorialTransaction::class)->name('cms.pages.publish');
        Route::post('/cms/pages/{page}/unpublish', [OperationsAdminController::class, 'unpublishPage'])->middleware(EditorialTransaction::class)->name('cms.pages.unpublish');
        Route::post('/cms/pages/{page}/archive', [OperationsAdminController::class, 'archivePage'])->middleware(EditorialTransaction::class)->name('cms.pages.archive');
        Route::post('/cms/pages/{page}/delete', [OperationsAdminController::class, 'softDeletePage'])->middleware(EditorialTransaction::class)->name('cms.pages.delete');

        Route::middleware('permission:cms.manage|cms.media.manage')->controller(MediaLibraryController::class)->group(function () {
            Route::get('/cms/media', 'index')->name('cms.media.index');
            Route::post('/cms/albums','album')->name('cms.albums');
            Route::post('/cms/media/{media}', 'change')->name('cms.media.change');
        });
        Route::post('/cms/media', [OperationsAdminController::class, 'storeMedia'])->name('cms.media.store');
        Route::post('/cms/faqs', [OperationsAdminController::class, 'storeFaq'])->middleware(EditorialTransaction::class)->name('cms.faqs.store');
        Route::post('/cms/faqs/{faq}/update', [OperationsAdminController::class, 'updateFaq'])->middleware(EditorialTransaction::class)->name('cms.faqs.update');
        Route::post('/cms/faqs/{faq}/toggle', [OperationsAdminController::class, 'toggleFaq'])->middleware(EditorialTransaction::class)->name('cms.faqs.toggle');
        Route::post('/cms/faqs/{faq}/reorder', [OperationsAdminController::class, 'reorderFaq'])->middleware(EditorialTransaction::class)->name('cms.faqs.reorder');
        Route::post('/cms/faqs/{faq}/delete', [OperationsAdminController::class, 'softDeleteFaq'])->middleware(EditorialTransaction::class)->name('cms.faqs.delete');
        Route::post('/cms/trash/{kind}/{id}/restore', [OperationsAdminController::class, 'restoreCmsItem'])
            ->whereIn('kind', ['posts', 'pages', 'faqs'])
            ->whereNumber('id')
            ->name('cms.trash.restore');
        Route::post('/cms/enquiries/{enquiry}/resolve', [OperationsAdminController::class, 'resolveEnquiry'])->name('cms.enquiries.resolve');
        Route::post('/cms/enquiries/{enquiry}/reply', [OperationsAdminController::class, 'replyEnquiry'])->name('cms.enquiries.reply');
        Route::post('/cms/tickets/{ticket}/reply', [OperationsAdminController::class, 'replySupportTicket'])->name('cms.tickets.reply');
        Route::post('/cms/profile/{appointment}', [OperationsAdminController::class,'approveProfile'])->name('cms.profile');
        Route::post('/cms/announcements', [OperationsAdminController::class, 'storeAnnouncement'])->name('cms.announcements.store');

        // Users, Roles, Executive Appointments, Settings, Audit Logs
        Route::get('/users', [OperationsAdminController::class, 'usersIndex'])->name('users.index');
        Route::post('/users', [OperationsAdminController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/update', [OperationsAdminController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/verify-email', [OperationsAdminController::class, 'verifyUserEmail'])->name('users.verify-email');
        Route::post('/users/{user}/send-reset-link', [OperationsAdminController::class, 'sendUserPasswordResetLink'])->name('users.send-reset-link');
        Route::post('/users/{user}/reset-password', [OperationsAdminController::class, 'resetUserPassword'])->name('users.reset-password');
        Route::post('/users/{user}/roles', [OperationsAdminController::class, 'syncUserRoles'])->name('users.roles.sync');
        Route::post('/users/{user}/toggle-active', [OperationsAdminController::class, 'toggleUserActive'])->name('users.toggle-active');
        Route::post('/users/{user}/delete', [OperationsAdminController::class, 'softDeleteUser'])->name('users.delete');
        Route::post('/users/{id}/restore', [OperationsAdminController::class, 'restoreUser'])->whereNumber('id')->name('users.restore');
        Route::post('/users/executive-appointments', [OperationsAdminController::class, 'storeExecutiveAppointment'])->name('users.appointments.store');
        Route::post('/users/executive-appointments/{appointment}/toggle', [OperationsAdminController::class, 'toggleExecutiveAppointment'])->name('users.appointments.toggle');

        Route::get('/settings', [OperationsAdminController::class, 'settingsIndex'])->name('settings.index');
        Route::post('/settings', [OperationsAdminController::class, 'updateSettings'])->name('settings.update');

        Route::post('/notifications/broadcast', [OperationsAdminController::class, 'sendBroadcastNotification'])->name('notifications.broadcast');

        Route::get('/audit-logs', [OperationsAdminController::class, 'auditIndex'])->name('audit.index');
        Route::get('/audit-logs/export.csv', [OperationsAdminController::class, 'exportAuditCsv'])->name('audit.export.csv');
    });
