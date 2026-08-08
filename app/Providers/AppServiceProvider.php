<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(12)
            ->mixedCase()
            ->letters()
            ->numbers()
            ->symbols());

        $this->configurePublicRateLimiters();
        
        if (str_contains((string) config('app.url'), 'ngrok-free')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }

    private function configurePublicRateLimiters(): void
    {
        RateLimiter::for('mobile-login', function (Request $request): array {
            $identity = Str::lower(trim((string) $request->input('email', 'unknown')));

            return [
                Limit::perMinutes(2, 5)
                    ->by("mobile-login:identity:{$identity}|{$request->ip()}")
                    ->response(fn (Request $request, array $headers) => response()->json([
                        'message' => 'Too many login attempts. Please wait before trying again.',
                    ], 429, $headers)),
                Limit::perMinute(30)
                    ->by("mobile-login:ip:{$request->ip()}")
                    ->response(fn (Request $request, array $headers) => response()->json([
                        'message' => 'Too many login attempts from this connection. Please try again shortly.',
                    ], 429, $headers)),
            ];
        });

        RateLimiter::for('student-registration', fn (Request $request): array =>
            $this->registrationLimits($request, 'student-registration'));

        RateLimiter::for('parent-registration', fn (Request $request): array =>
            $this->registrationLimits($request, 'parent-registration'));

        RateLimiter::for('contact-request', function (Request $request): array {
            $identity = Str::lower(trim((string) $request->input('email', 'unknown')));

            return [
                Limit::perMinutes(10, 3)
                    ->by("contact-request:identity:{$identity}|{$request->ip()}")
                    ->response(fn (Request $request, array $headers) => back()
                        ->withInput($request->except(['password', 'password_confirmation']))
                        ->withErrors(['contact_request' => 'Too many contact requests were submitted. Please wait before trying again.'])
                        ->withHeaders($headers)),
                Limit::perHour(15)
                    ->by("contact-request:ip:{$request->ip()}")
                    ->response(fn (Request $request, array $headers) => back()
                        ->withInput($request->except(['password', 'password_confirmation']))
                        ->withErrors(['contact_request' => 'This connection has submitted too many contact requests. Please try again later.'])
                        ->withHeaders($headers)),
            ];
        });
    }

    private function registrationLimits(Request $request, string $prefix): array
    {
        $identity = Str::lower(trim((string) $request->input('email', 'unknown')));

        return [
            Limit::perMinutes(10, 5)
                ->by("{$prefix}:identity:{$identity}|{$request->ip()}")
                ->response(fn (Request $request, array $headers) => back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['registration' => 'Too many registration attempts. Please wait before trying again.'])
                    ->withHeaders($headers)),
            Limit::perHour(30)
                ->by("{$prefix}:ip:{$request->ip()}")
                ->response(fn (Request $request, array $headers) => back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['registration' => 'This connection has submitted too many registrations. Please try again later.'])
                    ->withHeaders($headers)),
        ];
    }
}
