<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\LetterRequest;
use App\Models\Notification;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\BookingPolicy;
use App\Policies\ComplaintPolicy;
use App\Policies\LetterRequestPolicy;
use App\Policies\UserPolicy;
use App\Services\Academic\AcademicApiClient;
use App\Services\Academic\HttpAcademicClient;
use App\Services\Academic\MockAcademicClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AcademicApiClient::class, function (): AcademicApiClient {
            $mode = (string) config('campus.academic.mode', 'mock');
            $timeout = (int) config('campus.academic.timeout', 5);

            if ($mode === 'live') {
                return new HttpAcademicClient(
                    baseUrl: (string) config('campus.academic.base_url'),
                    timeout: $timeout,
                );
            }

            return new MockAcademicClient(
                seedPath: database_path('seeds/mock_akademik.json'),
                slowNim: (string) config('campus.academic.slow_nim', '9999999999'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(LetterRequest::class, LetterRequestPolicy::class);
        Gate::policy(Complaint::class, ComplaintPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // Administrators have full access (FR-U4); other rules still apply per-policy.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->isAdmin() ? true : null;
        });

        view()->composer('layouts.app', function (View $view): void {
            $user = auth()->user();
            $view->with('unreadCount', $user
                ? Notification::where('user_id', $user->id)->where('is_read', false)->count()
                : 0);
        });
    }
}
