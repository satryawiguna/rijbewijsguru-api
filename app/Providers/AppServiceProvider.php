<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use App\Models\Answer;
use App\Models\Question;
use App\Observers\AnswerObserver;
use App\Observers\QuestionObserver;
class AppServiceProvider extends ServiceProvider
{
    /**
      * Register any application services.
      */
     public function register(): void
     {
         // Repository bindings
         $this->app->bind(\App\Repositories\Contracts\IUserRepository::class, \App\Repositories\UserRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IPlanRepository::class, \App\Repositories\PlanRepository::class);
         $this->app->bind(\App\Repositories\Contracts\ISubscriptionRepository::class, \App\Repositories\SubscriptionRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IProfileRepository::class, \App\Repositories\ProfileRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IInvoiceRepository::class, \App\Repositories\InvoiceRepository::class);
         $this->app->bind(\App\Repositories\Contracts\ICategoryRepository::class, \App\Repositories\CategoryRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IExamRepository::class, \App\Repositories\ExamRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IStudentExamRepository::class, \App\Repositories\StudentExamRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IPartnerStudentRepository::class, \App\Repositories\PartnerStudentRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IPartnerDashboardRepository::class, \App\Repositories\PartnerDashboardRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IQuestionRepository::class, \App\Repositories\QuestionRepository::class);
         $this->app->bind(\App\Repositories\Contracts\ICustomSubscriptionRequestRepository::class, \App\Repositories\CustomSubscriptionRequestRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IAdminDashboardRepository::class, \App\Repositories\AdminDashboardRepository::class);
         $this->app->bind(\App\Repositories\Contracts\IBadgeRepository::class, \App\Repositories\BadgeRepository::class);
         
         // Service bindings
         $this->app->bind(\App\Services\Contracts\IAuthService::class, \App\Services\AuthService::class);
         $this->app->bind(\App\Services\Contracts\IUserService::class, \App\Services\UserService::class);
         $this->app->bind(\App\Services\Contracts\IPlanService::class, \App\Services\PlanService::class);
         $this->app->bind(\App\Services\Contracts\ISubscriptionService::class, \App\Services\SubscriptionService::class);
         $this->app->bind(\App\Services\Contracts\ICategoryService::class, \App\Services\CategoryService::class);
         $this->app->bind(\App\Services\Contracts\IExamService::class, \App\Services\ExamService::class);
         $this->app->bind(\App\Services\Contracts\IStudentExamService::class, \App\Services\StudentExamService::class);
         $this->app->bind(\App\Services\Contracts\IStripeService::class, \App\Services\StripeService::class);
         $this->app->bind(\App\Services\Contracts\IPartnerStudentService::class, \App\Services\PartnerStudentService::class);
         $this->app->bind(\App\Services\Contracts\IPartnerDashboardService::class, \App\Services\PartnerDashboardService::class);
         $this->app->bind(\App\Services\Contracts\IQuestionService::class, \App\Services\QuestionService::class);
         $this->app->bind(\App\Services\Contracts\ICustomSubscriptionRequestService::class, \App\Services\CustomSubscriptionRequestService::class);
         $this->app->bind(\App\Services\Contracts\IAdminDashboardService::class, \App\Services\AdminDashboardService::class);
         $this->app->bind(\App\Services\Contracts\IBadgeService::class, \App\Services\BadgeService::class);
         $this->app->bind(\App\Services\Contracts\IPdfExportService::class, \App\Services\PdfExportService::class);
     }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register model observers for automatic TTS regeneration on edit.
        Question::observe(QuestionObserver::class);
        Answer::observe(AnswerObserver::class);

        // Configure Passport for machine-to-machine authentication
        Passport::tokensCan([
            'client-access' => 'Access public data endpoints',
        ]);

        Passport::setDefaultScope('client-access');

        // Scramble API security.
        Scramble::afterOpenApiGenerated(function (OpenApi $openApi) {
            $openApi->secure(SecurityScheme::http('bearer'));
        });

        // Patch api.json file after Scramble export to include resend-invitation response schema
        if (app()->environment('local', 'staging') || php_sapi_name() === 'cli') {
            // Hook into artisan command completion
            $this->commands([
                \Illuminate\Console\Scheduling\ScheduleListCommand::class
            ]);
        }
    }
}
