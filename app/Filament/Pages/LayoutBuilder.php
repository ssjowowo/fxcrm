<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CustomFields\CustomFieldResource;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LayoutBuilder extends Page
{
    protected string $view = 'filament.pages.layout-builder';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Customization';

    protected static ?int $navigationSort = 25;

    protected static ?string $title = 'Layout Builder';

    #[\Livewire\Attributes\Url(as: 'model')]
    public string $modelType = '';

    #[\Livewire\Attributes\Url(as: 'context')]
    public string $context = 'form';

    #[\Livewire\Attributes\Url(as: 'role', except: '')]
    public ?string $role = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('model_layout.publish') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $supported = CustomFieldResource::supportedModels();

        if ($this->modelType === '' || ! array_key_exists($this->modelType, $supported)) {
            $this->modelType = array_key_first($supported);
        }

        if (! in_array($this->context, ['form', 'table', 'infolist'], true)) {
            $this->context = 'form';
        }
    }

    public function getSupportedModels(): array
    {
        return CustomFieldResource::supportedModels();
    }

    public function getContexts(): array
    {
        return [
            'form' => 'Form',
            'table' => 'Table',
            'infolist' => 'Infolist',
        ];
    }

    public function getRoles(): array
    {
        return [
            '' => 'All roles',
            'super_admin' => 'Super admin',
            'brand_admin' => 'Brand admin',
            'team_manager' => 'Team manager',
            'member' => 'Member',
        ];
    }

    public function getRoleValue(): ?string
    {
        return $this->role === '' ? null : $this->role;
    }
}
