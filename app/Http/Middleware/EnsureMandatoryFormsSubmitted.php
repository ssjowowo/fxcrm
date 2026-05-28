<?php

namespace App\Http\Middleware;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Filament\Portal\Pages\FormRender;
use App\Filament\Portal\Pages\OnboardingWizard;
use App\Models\BrandOnboardingSetting;
use App\Models\Client;
use App\Models\Form;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a portal client from the rest of the panel until every form whose
 * mandatory_rules_json matches them has a non-draft submission. Honours the
 * brand's portal_gate_mode (hard_redirect vs soft_banner) and composes with
 * EnsureOnboardingComplete by allowlisting the onboarding wizard.
 */
class EnsureMandatoryFormsSubmitted
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = auth('portal')->user();
        if (! $client instanceof Client) {
            return $next($request);
        }

        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $next($request);
        }

        $pending = $this->firstPendingMandatoryForm($client);
        if ($pending === null) {
            return $next($request);
        }

        if (BrandOnboardingSetting::forBrand($tenant->getKey())->portal_gate_mode !== 'hard_redirect') {
            // soft_banner: a render hook surfaces the prompt; never redirect.
            return $next($request);
        }

        $formUrl = FormRender::getUrl(['code' => $pending->code], tenant: $tenant);
        $wizardUrl = OnboardingWizard::getUrl(tenant: $tenant);

        if ($request->fullUrlIs($formUrl.'*')
            || $request->fullUrlIs($wizardUrl.'*')
            || $request->routeIs('filament.portal.auth.logout')) {
            return $next($request);
        }

        return redirect($formUrl);
    }

    private function firstPendingMandatoryForm(Client $client): ?Form
    {
        $forms = Form::query()
            ->where('status', 'published')
            ->whereNotNull('mandatory_rules_json')
            ->get();

        if ($forms->isEmpty()) {
            return null;
        }

        $evaluator = app(RuleEvaluator::class);
        $subject = new ClientRuleSubject($client);

        foreach ($forms as $form) {
            $rules = $form->mandatory_rules_json;
            if (empty($rules)) {
                continue;
            }
            if (! $evaluator->evaluate($rules, $subject)) {
                continue;
            }
            if (! $client->hasSubmittedForm($form->code)) {
                return $form;
            }
        }

        return null;
    }
}
