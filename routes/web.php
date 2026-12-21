<?php

use App\Support\Roles;
use App\Http\Controllers\AiAssistant\ChatController as AiChatController;
use App\Http\Controllers\AiAssistant\MonitoringController as AiMonitoringController;
use App\Http\Controllers\AiAssistant\SettingsController as AiSettingsController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseEnrollmentController;
use App\Http\Controllers\CourseForumController as AdminCourseForumController;
use App\Http\Controllers\CourseLessonController;
use App\Http\Controllers\CourseModuleController;
use App\Http\Controllers\CourseSearchController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\KompetensiTagController;
use App\Http\Controllers\LearningCategoryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Peserta\CatalogEnrollmentController;
use App\Http\Controllers\Peserta\CourseForumController;
use App\Http\Controllers\Peserta\CertificateController as PesertaCertificateController;
use App\Http\Controllers\Peserta\LessonController as PesertaLessonController;
use App\Http\Controllers\Peserta\PortalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/', [LandingPageController::class, 'index'])->name('landing-page.index');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('privacy');

// Masuk / daftar dengan Google (aktif bila diatur di Integrasi > Keamanan Login)
Route::middleware(['guest', 'throttle:20,1'])->prefix('auth/google')->name('auth.google.')->controller(\App\Http\Controllers\Auth\GoogleLoginController::class)->group(function () {
    Route::get('/', 'redirect')->name('redirect');
    Route::get('/callback', 'callback')->name('callback');
});

// Webhook payment gateway: tanpa sesi/CSRF, diverifikasi dengan tanda tangan HMAC.
Route::post('/payments/callback', \App\Http\Controllers\PaymentCallbackController::class)
    ->middleware('throttle:120,1')
    ->name('payments.callback');

Route::middleware(['auth', 'web'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profil/lengkapi', [\App\Http\Controllers\ProfileCompletionController::class, 'update'])->middleware('throttle:10,1')->name('profile.complete');

    Route::get('/dashboard', HomeController::class)->name('dashboard');

    Route::get('/course-search', CourseSearchController::class)->name('courses.search');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/h5p-assets/{lesson}/{path?}', [\App\Http\Controllers\Peserta\H5PAssetController::class, 'serve'])
        ->where('path', '.*')
        ->name('h5p.assets');

    // Kembali dari mode "masuk sebagai peserta" (hanya berlaku bila sesi impersonasi aktif).
    Route::post('/masuk-sebagai/kembali', [\App\Http\Controllers\ImpersonationController::class, 'stop'])->middleware('throttle:20,1')->name('impersonate.stop');

    // Riwayat aktivitas milik user yang login (semua role). Data terisolasi per user.
    Route::get('/aktivitas-saya', [\App\Http\Controllers\MyActivityController::class, 'index'])->name('activity.mine');
    Route::get('/aktivitas-saya/{activity}', [\App\Http\Controllers\MyActivityController::class, 'show'])->whereNumber('activity')->name('activity.mine.show');

    // Pengumuman untuk pengguna yang login (peserta / admin sesuai audiens).
    Route::get('/pengumuman', [\App\Http\Controllers\AnnouncementFeedController::class, 'index'])->name('announcements.feed');
    Route::post('/pengumuman/tutup', [\App\Http\Controllers\AnnouncementFeedController::class, 'dismiss'])->middleware('throttle:30,1')->name('announcements.dismiss');
    Route::get('/pengumuman/{announcement}/lampiran', [\App\Http\Controllers\AnnouncementFeedController::class, 'attachment'])->whereUuid('announcement')->middleware('throttle:60,1')->name('announcements.attachment');

    // AI Assistant (semua role; akses final ditentukan pengaturan global & per-role di backend).
    Route::prefix('ai-assistant')->name('ai-assistant.')->group(function () {
        Route::get('/', [AiChatController::class, 'index'])->name('chat');
        Route::get('/quota', [AiChatController::class, 'quota'])->name('quota');
        Route::get('/conversations', [AiChatController::class, 'conversations'])->name('conversations');
        Route::get('/conversations/{conversation}', [AiChatController::class, 'messages'])
            ->whereUuid('conversation')
            ->name('conversations.show');
        Route::post('/ask', [AiChatController::class, 'ask'])
            ->middleware('throttle:ai-assistant')
            ->name('ask');
    });

    Route::middleware(['role:peserta', \App\Http\Middleware\EnsureProfileIsComplete::class])->prefix('peserta')->name('peserta.')->group(function () {
        Route::get('/dashboard', [PortalController::class, 'dashboard'])
            ->middleware('permission:peserta dashboard view')
            ->name('dashboard');
        Route::get('/kursus', [PortalController::class, 'kursus'])->middleware('permission:peserta kursus view')->name('kursus.index');
        Route::get('/kursus/{course}', [PortalController::class, 'kursusShow'])->middleware('permission:peserta kursus view')->name('kursus.show');
        Route::get('/kursus/{course}/forum', [CourseForumController::class, 'index'])->middleware('permission:peserta kursus view')->name('kursus.forum.index');
        Route::post('/kursus/{course}/forum', [CourseForumController::class, 'storeThread'])->middleware('permission:peserta kursus view')->name('kursus.forum.store');
        Route::put('/kursus/{course}/forum/{thread}', [CourseForumController::class, 'updateThread'])->middleware('permission:peserta kursus view')->name('kursus.forum.update');
        Route::post('/kursus/{course}/forum/{thread}/reply', [CourseForumController::class, 'storeReply'])->middleware('permission:peserta kursus view')->name('kursus.forum.reply');
        Route::put('/kursus/{course}/forum/{thread}/reply/{reply}', [CourseForumController::class, 'updateReply'])->middleware('permission:peserta kursus view')->name('kursus.forum.reply.update');
        Route::post('/kursus/{course}/forum/{thread}/like', [CourseForumController::class, 'toggleLike'])->middleware('permission:peserta kursus view')->name('kursus.forum.like');
        Route::get('/kursus/{course}/materi/{lesson}', [PesertaLessonController::class, 'show'])->middleware('permission:peserta kursus view')->name('kursus.lessons.show');
        Route::get('/kursus/{course}/materi/{lesson}/cetak-sertifikat', [PesertaLessonController::class, 'printCertificate'])->middleware('permission:peserta kursus view')->name('kursus.lessons.certificate.print');
        Route::post('/kursus/{course}/materi/{lesson}/selesai', [PesertaLessonController::class, 'complete'])->middleware('permission:peserta kursus view')->name('kursus.lessons.complete');
        Route::post('/kursus/{course}/materi/{lesson}/kumpulkan', [PesertaLessonController::class, 'submit'])->middleware('permission:peserta kursus view')->name('kursus.lessons.submit');
        Route::post('/kursus/{course}/materi/{lesson}/survey', [PesertaLessonController::class, 'submitSurvey'])->middleware(['permission:peserta kursus view', 'throttle:20,1'])->name('kursus.lessons.survey.submit');
        Route::post('/kursus/{course}/materi/{lesson}/progres', [PesertaLessonController::class, 'trackProgress'])->middleware(['permission:peserta kursus view', 'throttle:90,1'])->name('kursus.lessons.progress');
        Route::get('/katalog', [PortalController::class, 'katalog'])->middleware('permission:peserta katalog view')->name('katalog.index');
        Route::post('/katalog/{course}/daftar', [CatalogEnrollmentController::class, 'store'])->middleware('permission:peserta katalog view')->name('katalog.enroll');
        // Pembelian kursus berbayar
        Route::middleware('permission:peserta katalog view')->controller(\App\Http\Controllers\Peserta\CoursePurchaseController::class)->group(function () {
            Route::get('/katalog/{course}/beli', 'checkout')->name('katalog.beli');
            Route::post('/katalog/{course}/beli', 'store')->middleware('throttle:10,1')->name('katalog.beli.store');
            Route::get('/pembelian', 'index')->name('pembelian.index');
            Route::get('/pembelian/{order}', 'show')->whereUuid('order')->name('pembelian.show');
            Route::get('/pembelian/{order}/status', 'status')->whereUuid('order')->middleware('throttle:60,1')->name('pembelian.status');
            Route::get('/pembelian/{order}/bayar', 'pay')->whereUuid('order')->name('pembelian.pay');
            Route::post('/pembelian/{order}/batal', 'cancel')->whereUuid('order')->name('pembelian.cancel');
            Route::get('/pembelian/{order}/simulasi', 'simulate')->whereUuid('order')->name('pembelian.simulasi');
            Route::post('/pembelian/{order}/simulasi', 'simulateResult')->whereUuid('order')->middleware('throttle:20,1')->name('pembelian.simulasi.submit');
        });
        Route::get('/progres', [PortalController::class, 'progres'])->middleware('permission:peserta progres view')->name('progres.index');
        Route::get('/sertifikat', [PortalController::class, 'sertifikat'])->middleware('permission:peserta sertifikat view')->name('sertifikat.index');
        Route::get('/sertifikat/{certificate}', [PesertaCertificateController::class, 'show'])->middleware('permission:peserta sertifikat view')->name('sertifikat.show');
        Route::post('/kursus/{course}/sertifikat', [PesertaCertificateController::class, 'issueFromEnrollment'])->middleware('permission:peserta sertifikat view')->name('sertifikat.issue');
    });

    Route::middleware('role:'.Roles::SUPER_ADMIN)->group(function () {
        Route::resource('users', App\Http\Controllers\UserController::class);
        Route::post('users/{user}/masuk-sebagai', [\App\Http\Controllers\ImpersonationController::class, 'start'])
            ->whereNumber('user')->middleware('throttle:10,1')->name('users.impersonate');
        Route::get('users/{user}/courses', [App\Http\Controllers\UserController::class, 'courses'])
            ->name('users.courses');
        Route::redirect('participants', '/users')->name('participants.index');
        Route::resource('roles', App\Http\Controllers\RoleAndPermissionController::class);
        Route::resource('courses', CourseController::class);
        Route::get('courses/{course}/available-participants', [CourseEnrollmentController::class, 'availableParticipants'])
            ->name('courses.enrollments.available');
        Route::post('courses/{course}/enrollments', [CourseEnrollmentController::class, 'store'])
            ->name('courses.enrollments.store');
        Route::delete('courses/{course}/enrollments/bulk', [CourseEnrollmentController::class, 'bulkDestroy'])
            ->name('courses.enrollments.bulk-destroy');
        Route::get('courses/{course}/enrollments/template', [CourseEnrollmentController::class, 'downloadTemplate'])
            ->name('courses.enrollments.template');
        Route::get('courses/{course}/enrollments/export', [CourseEnrollmentController::class, 'export'])
            ->name('courses.enrollments.export');
        Route::post('courses/{course}/enrollments/import', [CourseEnrollmentController::class, 'import'])
            ->name('courses.enrollments.import');
        Route::get('courses/{course}/enrollments/{enrollment}/progress', [CourseEnrollmentController::class, 'progress'])
            ->name('courses.enrollments.progress');
        Route::post('courses/{course}/enrollments/{enrollment}/completions', [CourseEnrollmentController::class, 'updateCompletions'])
            ->middleware('throttle:60,1')
            ->name('courses.enrollments.completions');
        Route::delete('courses/{course}/enrollments/{enrollment}', [CourseEnrollmentController::class, 'destroy'])
            ->name('courses.enrollments.destroy');

        Route::post('courses/{course}/duplikat', [\App\Http\Controllers\CourseDuplicationController::class, 'store'])->middleware(['permission:course create', 'throttle:10,1'])->name('courses.duplicate');
        Route::post('courses/{course}/modules', [CourseModuleController::class, 'store'])->name('courses.modules.store');
        Route::put('courses/{course}/modules/reorder', [CourseModuleController::class, 'reorder'])->name('courses.modules.reorder');
        Route::put('courses/{course}/modules/{module}', [CourseModuleController::class, 'update'])->name('courses.modules.update');
        Route::delete('courses/{course}/modules/{module}', [CourseModuleController::class, 'destroy'])->name('courses.modules.destroy');
        Route::post('courses/{course}/modules/{module}/lessons', [CourseLessonController::class, 'store'])->name('courses.modules.lessons.store');
        Route::put('courses/{course}/modules/{module}/lessons/{lesson}', [CourseLessonController::class, 'update'])->name('courses.modules.lessons.update');
        Route::delete('courses/{course}/modules/{module}/lessons/{lesson}', [CourseLessonController::class, 'destroy'])->name('courses.modules.lessons.destroy');

        Route::post('courses/{course}/forum', [AdminCourseForumController::class, 'storeThread'])->name('courses.forum.store');
        Route::put('courses/{course}/forum/{thread}', [AdminCourseForumController::class, 'updateThread'])->name('courses.forum.update');
        Route::post('courses/{course}/forum/{thread}/reply', [AdminCourseForumController::class, 'storeReply'])->name('courses.forum.reply');
        Route::put('courses/{course}/forum/{thread}/reply/{reply}', [AdminCourseForumController::class, 'updateReply'])->name('courses.forum.reply.update');
        Route::post('courses/{course}/forum/{thread}/like', [AdminCourseForumController::class, 'toggleLike'])->name('courses.forum.like');
        Route::get('learning-categories-export', [LearningCategoryController::class, 'export'])->name('learning-categories.export');
        Route::get('learning-categories-template', [LearningCategoryController::class, 'downloadTemplate'])->name('learning-categories.template');
        Route::post('learning-categories-import', [LearningCategoryController::class, 'import'])->name('learning-categories.import');
        Route::resource('learning-categories', LearningCategoryController::class);
        Route::get('kompetensi-tags', [KompetensiTagController::class, 'index'])->name('kompetensi-tags.index');
        Route::post('kompetensi-tags/refresh', [KompetensiTagController::class, 'refresh'])->name('kompetensi-tags.refresh');
        Route::get('certificate-templates/{certificateTemplate}/layout', [\App\Http\Controllers\CertificateTemplateController::class, 'editLayout'])->name('certificate-templates.layout.edit');
        Route::put('certificate-templates/{certificateTemplate}/layout', [\App\Http\Controllers\CertificateTemplateController::class, 'updateLayout'])->name('certificate-templates.layout.update');
        Route::resource('certificate-templates', \App\Http\Controllers\CertificateTemplateController::class);
        Route::resource('surveys', \App\Http\Controllers\SurveyController::class);
        
        // Survey Builder Routes
        Route::get('surveys/{survey}/builder', [\App\Http\Controllers\SurveyQuestionController::class, 'builder'])->name('surveys.builder');
        Route::post('surveys/{survey}/questions', [\App\Http\Controllers\SurveyQuestionController::class, 'store'])->name('surveys.questions.store');
        Route::put('surveys/{survey}/questions/{question}', [\App\Http\Controllers\SurveyQuestionController::class, 'update'])->name('surveys.questions.update');
        Route::delete('surveys/{survey}/questions/{question}', [\App\Http\Controllers\SurveyQuestionController::class, 'destroy'])->name('surveys.questions.destroy');
        Route::post('surveys/{survey}/questions/reorder', [\App\Http\Controllers\SurveyQuestionController::class, 'reorder'])->name('surveys.questions.reorder');

        // Import Soal Pilihan Ganda (Excel)
        Route::get('surveys-import-pg/template', [\App\Http\Controllers\SurveyQuestionImportController::class, 'template'])->name('surveys.import-pg.template');
        Route::get('surveys-import-pg/template-word', [\App\Http\Controllers\SurveyQuestionImportController::class, 'templateWord'])->name('surveys.import-pg.template-word');
        Route::post('surveys/{survey}/import-pg/preview', [\App\Http\Controllers\SurveyQuestionImportController::class, 'preview'])->name('surveys.import-pg.preview');
        Route::post('surveys/{survey}/import-pg', [\App\Http\Controllers\SurveyQuestionImportController::class, 'store'])->name('surveys.import-pg.store');
        Route::post('surveys/{survey}/import-pg/cancel', [\App\Http\Controllers\SurveyQuestionImportController::class, 'cancel'])->name('surveys.import-pg.cancel');
        
        // Survey Recap & Grading Routes
        Route::get('surveys/{survey}/recap', [\App\Http\Controllers\SurveyRecapController::class, 'index'])->name('surveys.recap.index');
        Route::post('surveys/responses/{response}/grade-essay', [\App\Http\Controllers\SurveyRecapController::class, 'gradeEssay'])->name('surveys.recap.grade-essay');
        Route::post('surveys/responses/{response}/reset', [\App\Http\Controllers\SurveyRecapController::class, 'resetAttempts'])->name('surveys.recap.reset-attempts');
        Route::get('surveys/{survey}/recap/export-participants', [\App\Http\Controllers\SurveyRecapController::class, 'exportParticipants'])->name('surveys.recap.export-participants');
        Route::get('surveys/{survey}/recap/export-courses', [\App\Http\Controllers\SurveyRecapController::class, 'exportCourses'])->name('surveys.recap.export-courses');

        // Log aktivitas seluruh user (Super Admin)
        Route::get('activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/export', [\App\Http\Controllers\ActivityLogController::class, 'export'])->name('activity-logs.export');
        Route::post('activity-logs/prune', [\App\Http\Controllers\ActivityLogController::class, 'prune'])->name('activity-logs.prune');
        Route::get('activity-logs/{activityLog}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->whereNumber('activityLog')->name('activity-logs.show');

        // AI Assistant — monitoring & audit (Super Admin saja)
        Route::middleware('permission:ai assistant monitor view')->group(function () {
            Route::get('ai-assistant-logs', [AiMonitoringController::class, 'dashboard'])->name('ai-assistant-logs.index');
            Route::get('ai-assistant-logs/users', [AiMonitoringController::class, 'users'])->name('ai-assistant-logs.users');
            Route::get('ai-assistant-logs/users/{user}', [AiMonitoringController::class, 'userDetail'])->name('ai-assistant-logs.users.show');
            Route::get('ai-assistant-logs/requests', [AiMonitoringController::class, 'requests'])->name('ai-assistant-logs.requests');
            Route::get('ai-assistant-logs/requests/{log}', [AiMonitoringController::class, 'showRequest'])->whereUuid('log')->name('ai-assistant-logs.requests.show');
            Route::get('ai-assistant-logs/audit', [AiMonitoringController::class, 'audit'])->name('ai-assistant-logs.audit');
        });
        Route::middleware('permission:ai assistant monitor export')->group(function () {
            Route::get('ai-assistant-logs/users-export', [AiMonitoringController::class, 'exportUsers'])->name('ai-assistant-logs.users.export');
            Route::get('ai-assistant-logs/requests-export', [AiMonitoringController::class, 'exportRequests'])->name('ai-assistant-logs.requests.export');
        });

        // AI Assistant — pengaturan (Super Admin saja)
        Route::middleware('permission:ai assistant setting manage')->prefix('ai-assistant-settings')->name('ai-assistant-settings.')->group(function () {
            Route::get('/', [AiSettingsController::class, 'edit'])->name('index');
            Route::put('/general', [AiSettingsController::class, 'updateGeneral'])->name('general');
            Route::put('/provider', [AiSettingsController::class, 'updateProvider'])->name('provider');
            Route::put('/provider/switch', [AiSettingsController::class, 'switchProvider'])->name('provider.switch');
            Route::put('/provider/model', [AiSettingsController::class, 'updateModel'])->name('provider.model');
            Route::put('/api-key', [AiSettingsController::class, 'updateApiKey'])->name('api-key');
            Route::delete('/api-key', [AiSettingsController::class, 'destroyApiKey'])->name('api-key.destroy');
            Route::post('/test-connection', [AiSettingsController::class, 'testConnection'])->name('test-connection');
            Route::put('/limits', [AiSettingsController::class, 'updateLimits'])->name('limits');
            Route::put('/security', [AiSettingsController::class, 'updateSecurity'])->name('security');
            Route::put('/access', [AiSettingsController::class, 'updateAccess'])->name('access');
            Route::post('/prune', [AiSettingsController::class, 'prune'])->name('prune');
        });

        // File Manager: pustaka berkas/video materi yang bisa dipakai ulang antar kursus
        Route::middleware('permission:course edit')->prefix('media-files')->name('media-files.')->group(function () {
            Route::get('/', [\App\Http\Controllers\FileManagerController::class, 'index'])->name('index');
            Route::get('/cari', [\App\Http\Controllers\FileManagerController::class, 'search'])->name('search');
            Route::post('/', [\App\Http\Controllers\FileManagerController::class, 'store'])->middleware('throttle:60,1')->name('store');
            Route::get('/{mediaFile}', [\App\Http\Controllers\FileManagerController::class, 'show'])->whereUuid('mediaFile')->name('show');
            Route::put('/{mediaFile}', [\App\Http\Controllers\FileManagerController::class, 'update'])->whereUuid('mediaFile')->name('update');
            Route::delete('/{mediaFile}', [\App\Http\Controllers\FileManagerController::class, 'destroy'])->whereUuid('mediaFile')->name('destroy');
        });

        // Pengumuman (Super Admin)
        Route::middleware('permission:announcement manage')->prefix('announcements')->name('announcements.')->group(function () {
            Route::get('/', [\App\Http\Controllers\AnnouncementController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\AnnouncementController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\AnnouncementController::class, 'store'])->name('store');
            Route::get('/{announcement}/edit', [\App\Http\Controllers\AnnouncementController::class, 'edit'])->whereUuid('announcement')->name('edit');
            Route::put('/{announcement}', [\App\Http\Controllers\AnnouncementController::class, 'update'])->whereUuid('announcement')->name('update');
            Route::patch('/{announcement}/toggle', [\App\Http\Controllers\AnnouncementController::class, 'toggle'])->whereUuid('announcement')->name('toggle');
            Route::delete('/{announcement}', [\App\Http\Controllers\AnnouncementController::class, 'destroy'])->whereUuid('announcement')->name('destroy');
        });

        // Integrasi (payment & WA gateway) + riwayat pembelian kursus
        Route::middleware('permission:integration manage')->controller(\App\Http\Controllers\IntegrationSettingController::class)->group(function () {
            Route::get('payment-gateways', 'payment')->name('payment-gateways.index');
            Route::get('wa-gateways', 'wa')->name('wa-gateways.index');
            Route::put('integrations/{type}', 'update')->whereIn('type', ['payment', 'whatsapp'])->name('integrations.update');
            Route::patch('integrations/{type}/toggle', 'toggle')->whereIn('type', ['payment', 'whatsapp'])->name('integrations.toggle');
            Route::post('payment-gateways/test', 'testPayment')->middleware('throttle:10,1')->name('payment-gateways.test');
            Route::post('wa-gateways/test', 'testWa')->middleware('throttle:10,1')->name('wa-gateways.test');
        });
        Route::middleware('permission:integration manage')->controller(\App\Http\Controllers\LoginSecurityController::class)->group(function () {
            Route::get('login-security', 'index')->name('login-securities.index');
            Route::put('login-security/{type}', 'update')->whereIn('type', ['turnstile', 'google_login'])->name('login-securities.update');
        });
        Route::middleware('permission:course order view')->controller(\App\Http\Controllers\CourseOrderController::class)->group(function () {
            Route::get('course-orders', 'index')->name('course-orders.index');
            Route::get('course-orders/export', 'export')->name('course-orders.export');
            Route::get('course-orders/{courseOrder}', 'show')->whereUuid('courseOrder')->name('course-orders.show');
            Route::post('course-orders/{courseOrder}/resend-wa', 'resendWa')->whereUuid('courseOrder')->middleware('throttle:10,1')->name('course-orders.resend-wa');
        });

        Route::middleware('permission:finance report view')->controller(\App\Http\Controllers\FinancialReportController::class)->group(function () {
            Route::get('financial-reports', 'index')->name('financial-reports.index');
            Route::get('financial-reports/export', 'export')->name('financial-reports.export');
        });

        Route::get('database-backups', [DatabaseBackupController::class, 'index'])->name('database-backups.index');
        Route::post('database-backups/download', [DatabaseBackupController::class, 'download'])->name('database-backups.download');
    });
});

Route::middleware(['auth', 'permission:test view'])->get('/tests', function () {
    dd('This is just a test and an example for permission and sidebar menu. You can remove this line on web.php, config/permission.php and config/generator.php');
})->name('tests.index');
