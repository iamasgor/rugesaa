<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Models\Advertisement;
use App\Models\Donation;
use App\Models\EventRegistration;
use App\Models\Membership;
use App\Models\User;
use App\Services\PayStationGateway;
use App\Services\QueueJobRecorder;
use App\Services\Sms\ApiNetSmsSender;
use App\Services\Sms\LogSmsSender;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PayStationGateway::class, fn (): PayStationGateway => new PayStationGateway(
            merchantId: config('services.paystation.merchant_id'),
            password: config('services.paystation.password'),
            sandbox: (bool) config('services.paystation.sandbox'),
            payWithCharge: (bool) config('services.paystation.pay_with_charge'),
            sandboxUrl: (string) config('services.paystation.sandbox_url'),
            liveUrl: (string) config('services.paystation.live_url'),
        ));

        $this->app->bind(SmsSender::class, function (): SmsSender {
            /** @var array{enabled: bool, url: string, user_id: string|null, user_password: string|null, campaign_type: string|null, route_id: string|null, sender: string|null, ca_bundle: string|null} $config */
            $config = config('services.sms');

            if (! $config['enabled'] || blank($config['user_id']) || blank($config['user_password'])) {
                return new LogSmsSender;
            }

            return new ApiNetSmsSender([...$config, 'user_id' => (string) $config['user_id'], 'user_password' => (string) $config['user_password']]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('view-directory', fn (User $user): bool => $user->hasMemberAccess());

        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('donations', fn (Request $request): Limit => Limit::perHour(10)->by($request->ip()));

        $this->recordQueueJobs();
    }

    /**
     * Log every queued job attempt for the admin queue log.
     */
    protected function recordQueueJobs(): void
    {
        Event::listen(JobProcessing::class, [QueueJobRecorder::class, 'processing']);
        Event::listen(JobProcessed::class, [QueueJobRecorder::class, 'processed']);
        Event::listen(JobExceptionOccurred::class, [QueueJobRecorder::class, 'exceptionOccurred']);
        Event::listen(JobFailed::class, [QueueJobRecorder::class, 'failed']);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Relation::morphMap([
            'membership' => Membership::class,
            'event_registration' => EventRegistration::class,
            'donation' => Donation::class,
            'advertisement' => Advertisement::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => Password::min(4));
    }
}
