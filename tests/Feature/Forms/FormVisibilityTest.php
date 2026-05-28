<?php

namespace Tests\Feature\Forms;

use App\Filament\Portal\Pages\MyForms;
use App\Models\Client;
use App\Models\Form;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class FormVisibilityTest extends TestCase
{
    private function actingClient(): Client
    {
        $client = Client::factory()->create(['brand_id' => $this->brand->getKey(), 'country_code' => 'GB']);
        $this->actingAs($client, 'portal');
        Filament::setCurrentPanel('portal');
        Filament::setTenant($this->brand, isQuiet: true);

        return $client;
    }

    public function test_my_forms_respects_visibility_rules(): void
    {
        Form::factory()->published()->create(['brand_id' => $this->brand->getKey(), 'code' => 'always_visible']);
        Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'matching_visible',
            'visibility_rules_json' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
        ]);
        Form::factory()->published()->create([
            'brand_id' => $this->brand->getKey(),
            'code' => 'hidden_form',
            'visibility_rules_json' => ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'ZZ'],
        ]);

        $this->actingClient();

        $codes = Livewire::test(MyForms::class)->instance()->getRows()->pluck('code')->all();

        $this->assertContains('always_visible', $codes);
        $this->assertContains('matching_visible', $codes);
        $this->assertNotContains('hidden_form', $codes);
    }
}
