<?php

namespace App\Filament\Pages;

use App\Models\Client;
use App\Models\Lead;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class RuleTester extends Page
{
    protected string $view = 'filament.pages.rule-tester';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Customization';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Rule Tester';

    public string $subjectClass = Client::class;

    public ?array $tree = null;

    public function mount(): void
    {
        $this->tree = [
            'and' => [
                ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
            ],
        ];
    }

    public function updatedSubjectClass(): void
    {
        $this->tree = [
            'and' => [
                ['attribute' => '', 'operator' => 'equals', 'value' => null],
            ],
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('rule_engine.test') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->can('rule_engine.test') ?? false;
    }

    public function getSubjectChoices(): array
    {
        return [
            Lead::class => 'Lead',
            Client::class => 'Client',
        ];
    }
}
