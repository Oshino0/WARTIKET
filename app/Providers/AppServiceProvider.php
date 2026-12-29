<?php

namespace App\Providers;

use App\Events\OrderPaid;
use App\Listeners\IssuePaidOrderTickets;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(OrderPaid::class, IssuePaidOrderTickets::class);

        // 6 per menit dan 30 per jam untuk tiap alamat IP.
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinute(6)->by('m:'.$request->ip()),
            Limit::perHour(30)->by('h:'.$request->ip()),
        ]);

        // Tautan reset memakai APP_URL, bukan header Host dari permintaan.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->email], false));
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Atur ulang kata sandi')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
            ->action('Buat kata sandi baru', call_user_func(ResetPassword::$createUrlCallback, $user, $token))
            ->line('Tautan berlaku 60 menit. Abaikan email ini bila Anda tidak memintanya.'));
    }
}
