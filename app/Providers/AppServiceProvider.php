<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(app_path('Modules/Monitoring/config.php'), 'monitoring');
        $this->mergeConfigFrom(app_path('Modules/TelegramAccess/config.php'), 'telegram_access');
        $this->mergeConfigFrom(app_path('Modules/TelegramSupport/config.php'), 'telegram_support');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->markdown('mail.auth.verify-email')
                ->subject(__('Verify Email Address'))
                ->line(__('Please click the button below to verify your email address.'))
                ->line(__('This email verification link will expire in :count minutes.', [
                    'count' => config('auth.verification.expire', 60),
                ]))
                ->action(__('Confirm email'), $url)
                ->line(__('If you did not create an account, no further action is required.'));
        });
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
