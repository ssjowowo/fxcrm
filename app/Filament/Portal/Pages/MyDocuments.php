<?php

namespace App\Filament\Portal\Pages;

use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentType;
use App\States\Document\Uploaded;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class MyDocuments extends Page
{
    protected string $view = 'filament.portal.pages.my-documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    protected static ?int $navigationSort = 30;

    protected static ?string $title = 'My Documents';

    public ?array $data = [];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Upload a document')
                    ->columns(2)
                    ->schema([
                        Select::make('document_type_id')
                            ->label('Document type')
                            ->options(fn () => DocumentType::query()->get()->mapWithKeys(fn ($t) => [$t->id => $t->label()]))
                            ->required(),
                        Select::make('purpose')
                            ->options(array_combine(Document::PURPOSES, Document::PURPOSES))
                            ->required(),
                        SpatieMediaLibraryFileUpload::make('file')
                            ->collection('document')
                            ->disk('public')
                            ->columnSpanFull()
                            ->required(),
                    ]),
            ]);
    }

    public function upload(): void
    {
        $data = $this->form->getState();
        $client = $this->client();

        $document = Document::create([
            'brand_id' => $client->brand_id,
            'document_type_id' => $data['document_type_id'],
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'purpose' => $data['purpose'],
            'status' => Uploaded::class,
            'uploaded_at' => now(),
        ]);

        // The SpatieMediaLibraryFileUpload stores against $data form-state;
        // associate to the document model.
        $this->form->model($document)->saveRelationships();

        Notification::make()->title('Document uploaded')->body('It is now under review.')->success()->send();
        $this->form->fill();
    }

    /** @return Collection<int, Document> */
    public function getDocuments(): Collection
    {
        return Document::query()
            ->with('documentType')
            ->where('subject_type', Client::class)
            ->where('subject_id', $this->client()->getKey())
            ->latest('id')
            ->get();
    }

    private function client(): Client
    {
        return auth('portal')->user();
    }
}
