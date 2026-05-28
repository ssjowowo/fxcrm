<?php

namespace App\Filament\Portal\Pages;

use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\Forms\FormFieldComponentBuilder;
use App\Services\Forms\FormSubmissionValidator;
use App\States\FormSubmission\Draft;
use App\States\FormSubmission\Submitted;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class FormRender extends Page
{
    protected string $view = 'filament.portal.pages.form-render';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public ?string $formCode = null;

    protected ?Form $formModel = null;

    public function mount(string $code): void
    {
        $this->formCode = $code;
        $form = $this->formRecord();

        $submission = $this->draftSubmission($form);
        $this->data = $submission?->data_json ?? [];
    }

    public function getTitle(): string
    {
        return $this->formRecord()->label();
    }

    public function formRecord(): Form
    {
        return $this->formModel ??= Form::query()
            ->where('code', $this->formCode)
            ->where('status', 'published')
            ->firstOrFail();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components(FormFieldComponentBuilder::componentsFor($this->formRecord()));
    }

    public function saveDraft(): void
    {
        $submission = $this->draftSubmission($this->formRecord())
            ?? $this->newSubmission($this->formRecord());

        $submission->update(['data_json' => $this->data]);

        Notification::make()->title('Draft saved')->success()->send();
    }

    public function submit(): void
    {
        $form = $this->formRecord();
        $client = $this->client();

        $validator = app(FormSubmissionValidator::class)->make($form, $this->data ?? [], $client);
        if ($validator->fails()) {
            Notification::make()->title('Please fix the errors')->danger()
                ->body(implode(' ', $validator->errors()->all()))->send();

            return;
        }

        $submission = $this->draftSubmission($form) ?? $this->newSubmission($form);
        $submission->update(['data_json' => $this->data, 'submitted_at' => now()]);
        $submission->status->transitionTo(Submitted::class);

        Notification::make()->title('Submission received')
            ->body("We'll review it and notify you.")->success()->send();

        $this->redirect(MyForms::getUrl(tenant: filament()->getTenant()));
    }

    private function draftSubmission(Form $form): ?FormSubmission
    {
        return FormSubmission::query()
            ->where('form_id', $form->getKey())
            ->where('subject_type', Client::class)
            ->where('subject_id', $this->client()->getKey())
            ->where('status', 'draft')
            ->latest('id')
            ->first();
    }

    private function newSubmission(Form $form): FormSubmission
    {
        return FormSubmission::create([
            'brand_id' => $form->brand_id,
            'form_id' => $form->getKey(),
            'version_at_submission' => $form->version,
            'subject_type' => Client::class,
            'subject_id' => $this->client()->getKey(),
            'status' => Draft::class,
            'data_json' => [],
        ]);
    }

    private function client(): Client
    {
        return auth('portal')->user();
    }
}
