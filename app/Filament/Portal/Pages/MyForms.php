<?php

namespace App\Filament\Portal\Pages;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class MyForms extends Page
{
    protected string $view = 'filament.portal.pages.my-forms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 20;

    protected static ?string $title = 'My Forms';

    /** @return Collection<int, array<string, mixed>> */
    public function getRows(): Collection
    {
        $client = auth('portal')->user();

        $submissions = FormSubmission::query()
            ->with('form')
            ->where('subject_type', Client::class)
            ->where('subject_id', $client->getKey())
            ->latest('id')
            ->get()
            ->unique('form_id');

        $evaluator = app(RuleEvaluator::class);
        $ruleSubject = new ClientRuleSubject($client);

        $published = Form::query()->where('status', 'published')->get()
            ->filter(function (Form $form) use ($evaluator, $ruleSubject) {
                $rules = $form->visibility_rules_json;

                return empty($rules) || $evaluator->evaluate($rules, $ruleSubject);
            });

        return $published->map(function (Form $form) use ($submissions) {
            $submission = $submissions->firstWhere('form_id', $form->getKey());

            return [
                'code' => $form->code,
                'name' => $form->label(),
                'status' => $submission?->status->label() ?? 'Not started',
                'status_value' => $submission?->status->getValue() ?? 'none',
                'updated_at' => $submission?->updated_at,
                'url' => FormRender::getUrl(['code' => $form->code], tenant: filament()->getTenant()),
            ];
        })->values();
    }
}
