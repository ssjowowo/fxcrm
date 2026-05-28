<?php

namespace Tests\Feature\RuleEngine;

use App\Models\Client;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class RuleBuilderDropdownTest extends TestCase
{
    public function test_picking_attribute_renders_operator_options(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('setLeafAttribute', '0', 'client.email');

        $tree = $component->get('tree');
        $this->assertSame('client.email', $tree['and'][0]['attribute']);

        $html = $component->html();
        $this->assertStringContainsString('value="contains"', $html);
        $this->assertStringContainsString('value="equals"', $html);
        $this->assertStringContainsString('value="starts_with"', $html);
        $this->assertStringNotContainsString('pick attribute first', $html);
    }

    public function test_picking_boolean_attribute_shows_boolean_operators(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('setLeafAttribute', '0', 'client.is_us_tax_resident');

        $html = $component->html();
        $this->assertStringContainsString('value="is_true"', $html);
        $this->assertStringContainsString('value="is_false"', $html);
        $this->assertStringNotContainsString('value="contains"', $html);
    }

    public function test_attribute_select_shows_email_option(): void
    {
        $this->actingAs($this->superAdmin);
        Filament::setTenant($this->brand);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class]);
        $html = $component->html();

        $this->assertStringContainsString('value="client.email"', $html);
        $this->assertStringContainsString('value="client.first_name"', $html);
        $this->assertStringContainsString('Fields', $html);
    }
}
