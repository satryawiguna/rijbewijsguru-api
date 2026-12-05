<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OAuthTokenController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\PartnerStudentController;
use App\Http\Controllers\Api\PartnerDashboardController;
use App\Http\Controllers\QuestionImportController;
use App\Http\Controllers\Api\ScrappedQuestionImportController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\CustomSubscriptionController;
use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\Admin\CustomSubscriptionAdminController;
use App\Http\Controllers\Api\Admin\QuestionVoiceController;
use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentBadgeController;
use App\Http\Controllers\Api\TempDownloadController;
use App\Http\Controllers\Api\Admin\BadgeController as AdminBadgeController;

// Stripe Webhook (must be outside auth middleware and CSRF protection)
Route::post('/stripe/payment/callback', [StripeWebhookController::class, 'handleWebhook'])
    ->name('stripe.payment.callback');

// Passport OAuth token endpoint (Machine-to-Machine authentication)
Route::post('/oauth/token', [OAuthTokenController::class, 'issueToken'])
    ->name('passport.token');

// Rute Publik
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login/2fa', [AuthController::class, 'initiateLogin2FA'])
    ;//->middleware('throttle:3,1');
Route::post('/verify-2fa', [AuthController::class, 'verify2FA'])
    ;//->middleware('throttle:3,1');


Route::post('/demo/register', [AuthController::class, 'registerDemo']);

Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
    ->middleware('throttle:6,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:6,1');

Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verify'])
    ->middleware([ 'throttle:6,1'])
    ->name('verification.verify');


// Machine-to-Machine authenticated routes (using Client Credentials Grant)
Route::prefix('client')
    // ->middleware('client')
    ->group(function () {
    Route::get('/plans', [PlanController::class, 'indexClient']);
    Route::get('/plans/{id}', [PlanController::class, 'show']);
    
    Route::post('/subscribe', [AuthController::class, 'subscribeClient']);
    Route::post('/subscribe-without-payment', [AuthController::class, 'subscribePartnerWithoutPayment']);

    // Custom subscription request routes (public)
    Route::post('/custom-subscription/request', [CustomSubscriptionController::class, 'submit']);
    Route::get('/custom-subscription/request/{code}', [CustomSubscriptionController::class, 'getByCode']);

    Route::get('/categories', [CategoryController::class, 'indexClient']);
    Route::get('/categories/{id}', [CategoryController::class, 'showClient']);
    Route::get('/exams', [ExamController::class, 'indexClient']);
    Route::get('/exams/{id}', [ExamController::class, 'showClient']);
});

// Rute yang Memerlukan Otentikasi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/plans', [PlanController::class, 'index']);

    // User Management Routes
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);

    // User Profile Routes
    Route::post('/users/{id}/profile', [ProfileController::class, 'update']); // POST for file uploads
    Route::post('/users/{id}/locale', [ProfileController::class, 'setLocale']); // POST for setting locale

    // Student Dashboard - Category listing with question and correct answer counts
    Route::get('/student/categories', [CategoryController::class, 'studentDashboard']);

    // Student Dashboard - Top statistics widgets
    Route::get('/student/dashboard/statistics', [DashboardController::class, 'statistics']);
    
    // Student Dashboard - Achievements
    Route::get('/student/dashboard/achievements', [DashboardController::class, 'achievements']);

    // Student Dashboard - Achievements
    Route::get('/student/dashboard/achievements', [DashboardController::class, 'achievements']);

    // Student Dashboard - Focus on Your Weakness (3 weakest categories)
    Route::get('/student/dashboard/focus-on-weakness', [DashboardController::class, 'focusOnWeakness']);
    // Student Dashboard - Chance of Success
    Route::get('/student/dashboard/chance-of-success', [DashboardController::class, 'chanceOfSuccess']);

    // Student Dashboard - Focus on Your Weakness (3 weakest categories)
    Route::get('/student/dashboard/focus-on-weakness', [DashboardController::class, 'focusOnWeakness']);

    // Category management routes
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Exam management routes
    Route::get('/exams', [ExamController::class, 'index']);
    Route::get('/exams/{id}', [ExamController::class, 'show']);
    Route::post('/exams', [ExamController::class, 'store']);
    Route::put('/exams/{id}', [ExamController::class, 'update']);
    Route::delete('/exams/{id}', [ExamController::class, 'destroy']);

    // Question import routes
    Route::post('/questions/import', [QuestionImportController::class, 'import']);
    Route::get('/questions/import/template', [QuestionImportController::class, 'downloadTemplate']);
    Route::get('/questions/import/instructions', [QuestionImportController::class, 'getInstructions']);
    Route::post('/questions/upload-image', [QuestionImportController::class, 'uploadImage']);    

    // Question management routes
    Route::get('/questions', [QuestionController::class, 'index']);
    Route::get('/questions/{id}', [QuestionController::class, 'show']);
    Route::post('/questions', [QuestionController::class, 'store']);
    Route::match(['put', 'post'], '/questions/{id}', [QuestionController::class, 'update']);
    Route::delete('/questions/{id}', [QuestionController::class, 'destroy']);
    
    // Answer management routes (under questions domain)
    Route::match(['put', 'post'], '/questions/{questionId}/answers/{answerId}', [QuestionController::class, 'updateAnswer']);

    
    // Scrapped question import route
    Route::post('/questions/import/scrapped', [ScrappedQuestionImportController::class, 'importScrapped']);

    // Student exam routes - must be defined before the generic route to avoid conflicts
    Route::get('/student/exams', [ExamController::class, 'indexStudent']);
    Route::post('/student/exams/{id}/start', [ExamController::class, 'startExam']);
    Route::post('/student/exercises/start', [ExamController::class, 'startExercise']);
    Route::post('/student/exams/{studentExamId}/questions/{questionId}/answer', [ExamController::class, 'submitAnswer']);
    Route::post('/student/exams/{studentExamId}/commit', [ExamController::class, 'commitExam']);
    Route::get('/student/exams/{studentExamId}/result', [ExamController::class, 'resultExam']);
    Route::get('/student/exams/{studentExamId}/questions/{questionId}/result', [ExamController::class, 'resultQuestion']);

    // Invoice and subscription management routes
    Route::get('/subscriptions', [SubscriptionController::class, 'index']);
    Route::get('/subscriptions/{id}', [SubscriptionController::class, 'show']);
    Route::post('/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel']);
    
    // Invoice repayment (direct payment processing)
    Route::post('/invoices/{invoice_id}/repay', [SubscriptionController::class, 'repay']);

    // Partner Student routes
    Route::get('/partner/students', [PartnerStudentController::class, 'index']);
    Route::post('/partner/students/export-pdf', [PartnerStudentController::class, 'exportPdf']);
    Route::post('/partner/students/invite', [PartnerStudentController::class, 'invite']);
    Route::get('/partner/students/{id}/performance', [PartnerStudentController::class, 'performance']);
    Route::post('/partner/students/{id}/performance/export-pdf', [PartnerStudentController::class, 'exportPerformancePdf']);
    Route::post('/partner/students/{id}/release-slot', [PartnerStudentController::class, 'releaseSlot']);
    Route::post('/partner/students/{id}/resend-invitation', [PartnerStudentController::class, 'resendInvitation']);
    Route::post('/partner/students/{id}/send-reminder', [PartnerStudentController::class, 'sendInvitationReminder']);
    Route::post('/partner/students/{id}/impersonate', [PartnerStudentController::class, 'impersonate']);
    Route::post('/partner/students/{id}/accept', [PartnerStudentController::class, 'acceptInvitation'])->withoutMiddleware('auth:sanctum');
    

    // Admin Dashboard
    Route::get('/admin/dashboard/summary', [Admin\DashboardController::class, 'summary']);
    Route::get('/admin/dashboard/user-growth', [Admin\DashboardController::class, 'userGrowth']);
    Route::get('/admin/dashboard/exam-attempts', [Admin\DashboardController::class, 'examAttempts']);
    Route::get('/admin/dashboard/pass-fail-ratio', [Admin\DashboardController::class, 'passFailRatio']);

    // Admin - Partner & Student management routes
    Route::prefix('admin/dashboard')->group(function () {
        Route::get('/partners', [PartnerController::class, 'index']);

        // Specific routes must be defined BEFORE wildcard {id} routes to avoid route conflicts
        Route::post('/partners/export-pdf', [PartnerController::class, 'exportPdf']);
        Route::post('/partners/{id}/students/export-pdf', [PartnerController::class, 'exportStudentsPdf']);
        Route::post('/students/export-pdf', [StudentController::class, 'exportPdf']);

        Route::get('/partners/{id}', [PartnerController::class, 'show']);
        Route::get('/partners/{id}/students', [PartnerController::class, 'students']);
        Route::get('/students', [StudentController::class, 'index']);
        Route::get('/students/{id}', [StudentController::class, 'show']);

        // New User Report
        Route::get('/new-users', [Admin\DashboardController::class, 'newUsers']);
        Route::post('/new-users/export-pdf', [Admin\DashboardController::class, 'exportNewUsersPdf']);

        // Revenue Report
        Route::get('/revenue', [Admin\DashboardController::class, 'revenue']);
        Route::post('/revenue/export-pdf', [Admin\DashboardController::class, 'exportRevenuePdf']);
    });

    // Admin - Custom Subscription Request routes
    Route::prefix('admin/custom-subscription-requests')->group(function () {
        Route::get('/', [CustomSubscriptionAdminController::class, 'index']);
        Route::post('/{id}/approve', [CustomSubscriptionAdminController::class, 'approve']);
        Route::post('/{id}/reject', [CustomSubscriptionAdminController::class, 'reject']);
    });

    // Admin - Question Voice (TTS) routes
    Route::prefix('admin/questions/voice')->group(function () {
        Route::post('/generate', [QuestionVoiceController::class, 'generate']);
        Route::post('/clean', [QuestionVoiceController::class, 'clean']);
    });
    // Student Badge routes
    Route::get('/student/badges', [StudentBadgeController::class, 'index']);

    // Admin - Badge management routes
    Route::prefix('admin/badges')->group(function () {
        Route::get('/', [AdminBadgeController::class, 'index']);
        Route::get('/{id}', [AdminBadgeController::class, 'show']);
        Route::post('/', [AdminBadgeController::class, 'store']);
        Route::match(['put', 'post'], '/{id}', [AdminBadgeController::class, 'update']);
        Route::delete('/{id}', [AdminBadgeController::class, 'destroy']);
    });

    // Partner Dashboard routes
    Route::get('/partner/dashboard/statistics', [DashboardController::class, 'partnerStatistics']);
    Route::get('/partner/history', [DashboardController::class, 'partnerHistory']);
    Route::put('/partner/dashboard/progress-notification-settings', [DashboardController::class, 'updateProgressNotificationSettings']);

    // Temporary PDF download (files auto-delete after download)
    Route::get('/temp-download/{filename}', [TempDownloadController::class, 'download'])->withoutMiddleware('auth:sanctum');
});
