<?php

namespace App\Filament\Portal\Pages;

use App\Models\Client;
use App\Models\ClientOnboardingProgress;
use App\Models\OnboardingFlow;
use App\Services\Onboarding\OnboardingFlowResolver;
use App\Services\Onboarding\OnboardingProgressEvaluator;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class OnboardingWizard extends Page
{
    protected string $view = 'filament.portal.pages.onboarding-wizard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Get started';

    public ?int $flowId = null;

    public ?int $progressId = null;

    public function mount(): void
    {
        $client = $this->client();

        if ($client->has_completed_onboarding) {
            $this->redirect(\Filament\Pages\Dashboard::getUrl(tenant: filament()->getTenant()));

            return;
        }

        $flow = app(OnboardingFlowResolver::class)->resolve($client);
        if (! $flow) {
            return;
        }

        $progress = app(OnboardingProgressEvaluator::class)->start($client, $flow);
        $this->flowId = $flow->getKey();
        $this->progressId = $progress->getKey();
    }

    public function flow(): ?OnboardingFlow
    {
        return $this->flowId ? OnboardingFlow::find($this->flowId) : null;
    }

    public function progress(): ?ClientOnboardingProgress
    {
        return $this->progressId ? ClientOnboardingProgress::find($this->progressId) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function getSteps(): array
    {
        $flow = $this->flow();
        $progress = $this->progress();
        if (! $flow || ! $progress) {
            return [];
        }

        $evaluator = app(OnboardingProgressEvaluator::class);

        return collect($flow->steps())->map(function (array $step, int $i) use ($flow, $progress, $evaluator) {
            return [
                'index' => $i,
                'code' => $step['step_code'] ?? (string) $i,
                'type' => $step['step_type'],
                'is_current' => $i === $progress->current_step_index,
                'is_complete' => $evaluator->isStepComplete($this->client(), $flow, $i),
                'config' => $step['step_config_json'] ?? [],
            ];
        })->all();
    }

    public function currentStepUrl(): ?string
    {
        $steps = $this->getSteps();
        $current = collect($steps)->firstWhere('is_current', true);
        if (! $current) {
            return null;
        }

        return match ($current['type']) {
            'form_submission' => isset($current['config']['form_code'])
                ? FormRender::getUrl(['code' => $current['config']['form_code']], tenant: filament()->getTenant())
                : null,
            'document_upload' => class_exists(MyDocuments::class)
                ? MyDocuments::getUrl(tenant: filament()->getTenant())
                : null,
            'kyc_verification' => class_exists(KycVerification::class)
                ? KycVerification::getUrl(tenant: filament()->getTenant())
                : null,
            default => null,
        };
    }

    public function advance(): void
    {
        $progress = $this->progress();
        if (! $progress) {
            return;
        }

        app(OnboardingProgressEvaluator::class)->advance($progress);
        $fresh = $progress->fresh();

        if ($fresh->status === 'completed') {
            Notification::make()->title('Onboarding complete!')->success()->send();
            $this->redirect(\Filament\Pages\Dashboard::getUrl(tenant: filament()->getTenant()));

            return;
        }

        Notification::make()->title('Step completed')->success()->send();
    }

    private function client(): Client
    {
        return auth('portal')->user();
    }
}
