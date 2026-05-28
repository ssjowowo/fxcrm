<?php

namespace App\Providers;

use App\Listeners\RecordImpersonationEnd;
use App\Listeners\RecordImpersonationStart;
use App\Listeners\Schedule\WriteTaskRun;
use App\Models\Brand;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Observers\BrandObserver;
use App\Support\Observability\NewRelicReporter;
use Filament\Facades\Filament;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\RedisCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Facades\Health;
use Spatie\Permission\PermissionRegistrar;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\RuleEngine\AttributeProviders\AttributeProviderRegistry::class, function () {
            $registry = new \App\RuleEngine\AttributeProviders\AttributeProviderRegistry;

            // Lead attributes
            $registry->register(new \App\RuleEngine\AttributeProviders\Lead\CountryCodeProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Lead\HasCompleteAddressProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Lead\IsUsTaxResidentProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Lead\TeamProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\LeadJurisdictionAttributeProvider);

            // Client attributes
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\CountryCodeProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\IsUsTaxResidentProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\HasCompleteResidentialAddressProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\AddressIsVerifiedProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\DaysSinceRegistrationProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\ClientJurisdictionAttributeProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\VerificationLevelProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\HasVerifiedProofOfAddressProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\HasPendingScreeningReviewProvider);
            $registry->register(new \App\RuleEngine\AttributeProviders\Client\TeamProvider);

            // Auto-discovered raw column providers (skip when DB is not accessible).
            try {
                foreach (\App\RuleEngine\AttributeProviders\Common\ModelFieldProviderFactory::providersFor(\App\Models\Lead::class, 'lead') as $p) {
                    $registry->registerIfMissing($p);
                }
                foreach (\App\RuleEngine\AttributeProviders\Common\ModelFieldProviderFactory::providersFor(\App\Models\Client::class, 'client') as $p) {
                    $registry->registerIfMissing($p);
                }
            } catch (\Throwable) {
                // Schema not yet migrated (e.g. fresh install before migrate); registry will be missing field providers
            }

            return $registry;
        });

        $this->app->singleton(\App\Domain\RuleEngine\Operators\OperatorRegistry::class, function () {
            $registry = new \App\Domain\RuleEngine\Operators\OperatorRegistry;
            foreach ([
                \App\Domain\RuleEngine\Operators\EqualsOperator::class,
                \App\Domain\RuleEngine\Operators\NotEqualsOperator::class,
                \App\Domain\RuleEngine\Operators\InOperator::class,
                \App\Domain\RuleEngine\Operators\NotInOperator::class,
                \App\Domain\RuleEngine\Operators\GreaterThanOperator::class,
                \App\Domain\RuleEngine\Operators\GreaterThanOrEqualOperator::class,
                \App\Domain\RuleEngine\Operators\LessThanOperator::class,
                \App\Domain\RuleEngine\Operators\LessThanOrEqualOperator::class,
                \App\Domain\RuleEngine\Operators\BetweenOperator::class,
                \App\Domain\RuleEngine\Operators\ContainsOperator::class,
                \App\Domain\RuleEngine\Operators\StartsWithOperator::class,
                \App\Domain\RuleEngine\Operators\EndsWithOperator::class,
                \App\Domain\RuleEngine\Operators\RegexMatchOperator::class,
                \App\Domain\RuleEngine\Operators\IsNullOperator::class,
                \App\Domain\RuleEngine\Operators\IsNotNullOperator::class,
                \App\Domain\RuleEngine\Operators\IsTrueOperator::class,
                \App\Domain\RuleEngine\Operators\IsFalseOperator::class,
                \App\Domain\RuleEngine\Operators\WithinLastDaysOperator::class,
                \App\Domain\RuleEngine\Operators\WithinLastHoursOperator::class,
                \App\Domain\RuleEngine\Operators\OlderThanDaysOperator::class,
            ] as $operatorClass) {
                $registry->register(new $operatorClass);
            }

            return $registry;
        });

        $this->app->singleton(\App\Domain\Kyc\KycProviderRegistry::class, function () {
            $registry = new \App\Domain\Kyc\KycProviderRegistry;
            $registry->register('null', \App\Domain\Kyc\Providers\NullKycProvider::class);
            $registry->register('sumsub', \App\Domain\Kyc\Providers\SumsubKycAdapter::class);

            return $registry;
        });

        $this->app->scoped(\App\Domain\RuleEngine\AttributeResolver::class);
        $this->app->scoped(\App\Domain\RuleEngine\RuleParser::class);
        $this->app->scoped(\App\Domain\RuleEngine\RuleEvaluator::class);
    }

    public function boot(): void
    {
        \Livewire\Volt\Volt::mount([
            resource_path('views/livewire'),
        ]);

        app(PermissionRegistrar::class)
            ->setPermissionClass(Permission::class)
            ->setRoleClass(Role::class);

        Brand::observe(BrandObserver::class);

        Gate::before(function (User $user) {
            return $user->hasRole('super_admin') ? true : null;
        });

        Event::listen(EnterImpersonation::class, RecordImpersonationStart::class);
        Event::listen(LeaveImpersonation::class, RecordImpersonationEnd::class);

        Event::listen(
            \App\Events\Kyc\KycSubmissionStarting::class,
            \App\Listeners\Conversion\AutoConvertOnKycStart::class,
        );

        Event::listen(ScheduledTaskStarting::class, [WriteTaskRun::class, 'handle']);
        Event::listen(ScheduledTaskFinished::class, [WriteTaskRun::class, 'handle']);
        Event::listen(ScheduledTaskFailed::class, [WriteTaskRun::class, 'handle']);

        $this->configureObservability();
        $this->registerHealthChecks();
        $this->registerRateLimiters();
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)
            ->by($request->ip()));

        RateLimiter::for('lead_capture', fn (Request $request) => Limit::perHour(
            (int) env('LEAD_CAPTURE_RATE_LIMIT', 60),
        )->by($request->ip()));
    }

    private function configureObservability(): void
    {
        $containerRole = (string) env('CONTAINER_ROLE', 'web');

        if (class_exists(\Sentry\SentrySdk::class) && app()->bound('sentry')) {
            \Sentry\configureScope(function (\Sentry\State\Scope $scope) use ($containerRole): void {
                $scope->setTag('container_role', $containerRole);

                $tenant = Filament::getTenant();
                if ($tenant instanceof Brand) {
                    $scope->setTag('brand_id', (string) $tenant->getKey());
                }
            });
        }

        NewRelicReporter::configureTransaction(
            brandId: Filament::getTenant() instanceof Brand ? (string) Filament::getTenant()->getKey() : null,
        );
    }

    private function registerHealthChecks(): void
    {
        $role = (string) env('CONTAINER_ROLE', 'web');

        $checks = match ($role) {
            'web', 'webhooks' => [
                DatabaseCheck::new(),
                RedisCheck::new(),
                CacheCheck::new(),
            ],
            'scheduler' => [
                DatabaseCheck::new(),
                ScheduleCheck::new(),
            ],
            default => [
                DatabaseCheck::new(),
                RedisCheck::new(),
            ],
        };

        Health::checks($checks);
    }
}
