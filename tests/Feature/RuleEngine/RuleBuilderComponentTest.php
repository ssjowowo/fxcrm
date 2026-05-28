<?php

namespace Tests\Feature\RuleEngine;

use App\Models\Client;
use App\Models\Lead;
use Livewire\Livewire;
use Tests\TestCase;

class RuleBuilderComponentTest extends TestCase
{
    public function test_default_tree_is_initialised_with_empty_and_group(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class]);

        $tree = $component->get('tree');
        $this->assertArrayHasKey('and', $tree);
        $this->assertCount(1, $tree['and']);
        $this->assertSame('', $tree['and'][0]['attribute']);
    }

    public function test_add_leaf_appends_new_condition(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('addLeaf', '')
            ->assertSet('tree.and.1.attribute', '');
    }

    public function test_add_group_nests_new_group(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('addGroup', '', 'or');

        $tree = $component->get('tree');
        $this->assertArrayHasKey('or', $tree['and'][1]);
    }

    public function test_toggle_group_op_switches_and_to_or(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('toggleGroupOp', '');

        $tree = $component->get('tree');
        $this->assertArrayHasKey('or', $tree);
        $this->assertArrayNotHasKey('and', $tree);
    }

    public function test_wrap_in_not_wraps_root(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('wrapInNot', '');

        $tree = $component->get('tree');
        $this->assertArrayHasKey('not', $tree);
    }

    public function test_remove_node_drops_leaf(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('addLeaf', '')
            ->call('removeNode', '1');

        $tree = $component->get('tree');
        $this->assertCount(1, $tree['and']);
    }

    public function test_group_toolbar_survives_a_leaf_interaction(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->call('setLeafAttribute', '0', 'client.country_code');

        // The root must remain a group after selecting an attribute on its leaf...
        $tree = $component->get('tree');
        $this->assertArrayHasKey('and', $tree);
        $this->assertSame('client.country_code', $tree['and'][0]['attribute']);

        // ...and the group toolbar (with its wire:key) must still render.
        $component->assertSee('+ condition')
            ->assertSee('+ AND group')
            ->assertSee('wrap NOT')
            ->assertSeeHtml('wire:key="rb-grp-"');
    }

    public function test_interaction_recovers_when_modelable_parent_passes_null(): void
    {
        $this->actingAs($this->superAdmin);

        // Simulate the Filament parent re-passing a null bound value (a new
        // record whose rules_json has no default) between interactions.
        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('tree', null)
            ->call('setLeafAttribute', '0', 'client.country_code');

        $tree = $component->get('tree');
        $this->assertArrayHasKey('and', $tree, 'root must remain a group');
        $this->assertSame('client.country_code', $tree['and'][0]['attribute']);

        // The group toolbar must still render after the interaction.
        $component->assertSee('+ condition')->assertSee('wrap NOT');
    }

    public function test_apply_json_loads_a_valid_pasted_rule(): void
    {
        $this->actingAs($this->superAdmin);

        $json = json_encode([
            'or' => [
                ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
                ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'US'],
            ],
        ]);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('jsonDraft', $json)
            ->call('applyJson');

        $component->assertSet('jsonError', null);
        $component->assertSet('jsonSuccess', 'Rule applied.');
        $tree = $component->get('tree');
        $this->assertArrayHasKey('or', $tree);
        $this->assertCount(2, $tree['or']);
    }

    public function test_apply_json_rejects_unknown_attribute(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('jsonDraft', json_encode([
                'and' => [['attribute' => 'client.totally_made_up', 'operator' => 'equals', 'value' => 'x']],
            ]))
            ->call('applyJson');

        $this->assertStringContainsString('Unknown attribute', (string) $component->get('jsonError'));
    }

    public function test_apply_json_rejects_invalid_operator_for_attribute(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('jsonDraft', json_encode([
                'and' => [['attribute' => 'client.country_code', 'operator' => 'not_a_real_operator', 'value' => 'GB']],
            ]))
            ->call('applyJson');

        $this->assertStringContainsString('is not valid', (string) $component->get('jsonError'));
    }

    public function test_apply_json_rejects_malformed_json(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('jsonDraft', '{ this is not json }')
            ->call('applyJson');

        $this->assertNotNull($component->get('jsonError'));
        // Tree is untouched (still the default empty AND group).
        $this->assertArrayHasKey('and', $component->get('tree'));
    }

    public function test_apply_json_rejects_invalid_structure(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('jsonDraft', json_encode(['and' => 'not-a-list']))
            ->call('applyJson');

        $this->assertNotNull($component->get('jsonError'));
        // Tree is left as the default group, not the invalid payload.
        $this->assertIsArray($component->get('tree')['and']);
    }

    public function test_evaluate_returns_explanation_for_subject(): void
    {
        $this->actingAs($this->superAdmin);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'Test',
            'last_name' => 'Eval',
            'email' => 'eval-builder@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
            'country_code' => 'GB',
        ]);

        $component = Livewire::test('rule-builder', ['subjectClass' => Client::class])
            ->set('tree', [
                'and' => [
                    ['attribute' => 'client.country_code', 'operator' => 'equals', 'value' => 'GB'],
                ],
            ])
            ->set('sampleSubjectId', $client->getKey())
            ->call('evaluate');

        $result = $component->get('lastResult');
        $this->assertNotNull($result);
        $this->assertTrue($result['result']);
        $this->assertCount(1, $result['leaves']);
    }

    public function test_lead_subject_class_loads_lead_attributes(): void
    {
        $this->actingAs($this->superAdmin);

        $lead = Lead::create([
            'brand_id' => $this->brand->getKey(),
            'email' => 'rb-lead@test.test',
            'country_code' => 'GB',
        ]);

        $component = Livewire::test('rule-builder', ['subjectClass' => Lead::class])
            ->set('tree', [
                'and' => [
                    ['attribute' => 'lead.country_code', 'operator' => 'equals', 'value' => 'GB'],
                ],
            ])
            ->set('sampleSubjectId', $lead->getKey())
            ->call('evaluate');

        $this->assertTrue($component->get('lastResult')['result']);
    }
}
