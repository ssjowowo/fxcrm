<?php

namespace Tests\Feature\Documents;

use App\Filament\Resources\DocumentRequirements\Pages\CreateDocumentRequirement;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentRequirementFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);
    }

    public function test_create_page_renders_with_rule_builder(): void
    {
        Livewire::test(CreateDocumentRequirement::class)
            ->assertSuccessful()
            ->assertFormFieldExists('rules_json');
    }
}
