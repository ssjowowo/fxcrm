<?php

namespace App\Services\Onboarding;

use App\Models\Client;
use App\Models\ClientOnboardingProgress;
use App\Models\OnboardingFlow;

class OnboardingProgressEvaluator
{
    /**
     * Ensure a progress row exists for the client + flow.
     */
    public function start(Client $client, OnboardingFlow $flow): ClientOnboardingProgress
    {
        return ClientOnboardingProgress::firstOrCreate(
            ['client_id' => $client->getKey(), 'flow_id' => $flow->getKey(), 'status' => 'in_progress'],
            [
                'brand_id' => $client->brand_id,
                'flow_version_at_entry' => $flow->version,
                'current_step_index' => 0,
                'completed_steps_json' => [],
                'entered_at' => now(),
                'last_activity_at' => now(),
            ],
        );
    }

    /**
     * Whether a given step (by index) is complete for the client, by consuming
     * the underlying domain state (form submissions in Phase A; documents/KYC
     * wired in Phase C/D).
     */
    public function isStepComplete(Client $client, OnboardingFlow $flow, int $stepIndex): bool
    {
        $step = $flow->steps()[$stepIndex] ?? null;
        if ($step === null) {
            return false;
        }

        return match ($step['step_type']) {
            'form_submission' => $this->formStepComplete($client, $step),
            'document_upload' => $this->documentStepComplete($client, $step),
            'kyc_verification' => $this->kycStepComplete($client),
            default => false,
        };
    }

    /**
     * Advance the progress to the next required step; mark complete when all
     * required steps are done.
     */
    public function advance(ClientOnboardingProgress $progress): ClientOnboardingProgress
    {
        $client = $progress->client;
        $flow = $progress->flow;
        $steps = $flow->steps();

        $completed = $progress->completed_steps_json ?? [];
        $index = $progress->current_step_index;

        if (isset($steps[$index]) && $this->isStepComplete($client, $flow, $index)) {
            $completed[] = $steps[$index]['step_code'] ?? (string) $index;
            $index++;
        }

        $allDone = $index >= count($steps);

        $progress->update([
            'current_step_index' => min($index, max(0, count($steps) - 1)),
            'completed_steps_json' => array_values(array_unique($completed)),
            'status' => $allDone ? 'completed' : 'in_progress',
            'completed_at' => $allDone ? now() : null,
            'last_activity_at' => now(),
        ]);

        if ($allDone) {
            $client->update(['has_completed_onboarding' => true, 'onboarding_flow_version' => $flow->version]);
        }

        return $progress->refresh();
    }

    private function formStepComplete(Client $client, array $step): bool
    {
        $code = $step['step_config_json']['form_code'] ?? null;

        return $code ? $client->formStatus($code) === 'approved' || $client->hasSubmittedForm($code) : false;
    }

    private function documentStepComplete(Client $client, array $step): bool
    {
        // Wired fully in Phase C once documents exist; default false (placeholder).
        return method_exists($client, 'hasDocument')
            && ! empty($step['step_config_json']['required_purposes'] ?? [])
            && collect($step['step_config_json']['required_purposes'])
                ->every(fn ($purpose) => $client->hasDocument($purpose, 'approved'));
    }

    private function kycStepComplete(Client $client): bool
    {
        // Wired fully in Phase D; default false (placeholder).
        return method_exists($client, 'verificationLevelCode')
            && $client->verificationLevelCode() !== 'unverified';
    }
}
