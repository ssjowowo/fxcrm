<?php

namespace App\Concerns;

use App\Models\ClientOnboardingProgress;
use App\Models\ClientVerificationLevel;
use App\Models\Document;
use App\Models\FormSubmission;
use App\Models\KycSubmission;
use App\Models\ScreeningRecord;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Onboarding / forms / documents / verification helpers consumed by the Rule
 * Engine (see AttributeResolver dynamic patterns) and the portal. Accretes
 * methods across M2 phases A–D.
 */
trait HasVerificationJourney
{
    public function formSubmissions(): MorphMany
    {
        return $this->morphMany(FormSubmission::class, 'subject');
    }

    /** Latest submission status for a form code, or 'none'. */
    public function formStatus(string $formCode): string
    {
        $submission = $this->formSubmissions()
            ->whereHas('form', fn ($q) => $q->where('code', $formCode))
            ->latest('id')
            ->first();

        return $submission?->status->getValue() ?? 'none';
    }

    /** Whether a non-draft submission exists for the form code. */
    public function hasSubmittedForm(string $formCode): bool
    {
        return $this->formSubmissions()
            ->whereHas('form', fn ($q) => $q->where('code', $formCode))
            ->where('status', '!=', 'draft')
            ->exists();
    }

    public function onboardingProgress(): HasMany
    {
        return $this->hasMany(ClientOnboardingProgress::class, 'client_id');
    }

    /** Whether the client is currently in the named (in-progress) flow. */
    public function inOnboardingFlow(string $flowCode): bool
    {
        return $this->onboardingProgress()
            ->where('status', 'in_progress')
            ->whereHas('flow', fn ($q) => $q->where('code', $flowCode))
            ->exists();
    }

    /** The step_type of the client's current step in the named flow, or null. */
    public function onboardingStep(string $flowCode): ?string
    {
        $progress = $this->onboardingProgress()
            ->with('flow')
            ->whereHas('flow', fn ($q) => $q->where('code', $flowCode))
            ->latest('id')
            ->first();

        if (! $progress) {
            return null;
        }

        $steps = $progress->flow->steps();

        return $steps[$progress->current_step_index]['step_type'] ?? null;
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'subject');
    }

    public function kycSubmissions(): HasMany
    {
        return $this->hasMany(KycSubmission::class, 'client_id');
    }

    public function screeningRecords(): MorphMany
    {
        return $this->morphMany(ScreeningRecord::class, 'subject');
    }

    public function verificationLevel(): HasOne
    {
        return $this->hasOne(ClientVerificationLevel::class, 'client_id');
    }

    /**
     * Whether the client has a document of the given type code in the given
     * status (defaults to approved).
     */
    public function hasDocument(string $typeCode, string $status = 'approved'): bool
    {
        return $this->documents()
            ->where('status', $status)
            ->whereHas('documentType', fn ($q) => $q->where('code', $typeCode))
            ->exists();
    }

    /** Current verification level code, or 'unverified' when none set. */
    public function verificationLevelCode(): string
    {
        return $this->verificationLevel?->currentLevel?->code
            ?? optional($this->verificationLevel()->with('currentLevel')->first()?->currentLevel)->code
            ?? 'unverified';
    }
}

