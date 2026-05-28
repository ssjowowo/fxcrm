<?php

use App\Domain\RuleEngine\Operators\OperatorRegistry;
use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Domain\RuleEngine\Subjects\LeadRuleSubject;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Lead;
use App\RuleEngine\AttributeProviders\AttributeProviderRegistry;
use Livewire\Attributes\Modelable;
use Livewire\Component;

new class extends Component
{
    #[Modelable]
    public ?array $tree = null;

    public string $subjectClass = Client::class;

    public ?int $sampleSubjectId = null;

    public ?array $lastResult = null;

    public ?string $errorMessage = null;

    public string $jsonDraft = '';

    public ?string $jsonError = null;

    public ?string $jsonSuccess = null;

    public function mount(): void
    {
        $this->tree = $this->normalizeTree($this->tree);
        $this->jsonDraft = $this->encodeTree($this->tree);
    }

    private function encodeTree(array $tree): string
    {
        return json_encode($tree, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Guarantee the root is always a group (and/or) or a NOT-wrapper. When the
     * bound parent value is null/empty (e.g. a new record whose JSON column has
     * no default) or a bare leaf, wrap it so the group toolbar and path-based
     * mutations always resolve.
     *
     * @param  array<string, mixed>|null  $tree
     * @return array<string, mixed>
     */
    private function normalizeTree(?array $tree): array
    {
        if (empty($tree)) {
            return ['and' => [['attribute' => '', 'operator' => 'equals', 'value' => null]]];
        }

        if (isset($tree['and']) || isset($tree['or']) || isset($tree['not'])) {
            return $tree;
        }

        // A bare leaf node — wrap it in an AND group.
        return ['and' => [$tree]];
    }

    public function addLeaf(string $path): void
    {
        $this->mutate($path, function (array &$node) {
            $op = isset($node['and']) ? 'and' : (isset($node['or']) ? 'or' : null);
            if ($op === null) {
                return;
            }
            $node[$op][] = ['attribute' => '', 'operator' => 'equals', 'value' => null];
        });
    }

    public function addGroup(string $path, string $op = 'and'): void
    {
        $this->mutate($path, function (array &$node) use ($op) {
            $parentOp = isset($node['and']) ? 'and' : (isset($node['or']) ? 'or' : null);
            if ($parentOp === null) {
                return;
            }
            $node[$parentOp][] = [$op => [
                ['attribute' => '', 'operator' => 'equals', 'value' => null],
            ]];
        });
    }

    public function removeNode(string $path): void
    {
        if ($path === '') {
            return;
        }
        $segments = array_filter(explode('.', $path), fn ($s) => $s !== '');
        $segments = array_values($segments);
        if (count($segments) === 0) {
            return;
        }
        $lastIndex = (int) array_pop($segments);
        $parentPath = implode('.', $segments);
        $this->mutate($parentPath, function (array &$node) use ($lastIndex) {
            $parentOp = isset($node['and']) ? 'and' : (isset($node['or']) ? 'or' : null);
            if ($parentOp === null) {
                if (isset($node['not'])) {
                    unset($node['not']);
                }

                return;
            }
            array_splice($node[$parentOp], $lastIndex, 1);
            if (empty($node[$parentOp])) {
                $node[$parentOp][] = ['attribute' => '', 'operator' => 'equals', 'value' => null];
            }
        });
    }

    public function toggleGroupOp(string $path): void
    {
        $this->mutate($path, function (array &$node) {
            if (isset($node['and'])) {
                $node = ['or' => $node['and']];
            } elseif (isset($node['or'])) {
                $node = ['and' => $node['or']];
            }
        });
    }

    public function wrapInNot(string $path): void
    {
        $this->mutate($path, function (array &$node) {
            $node = ['not' => $node];
        });
    }

    public function unwrapNot(string $path): void
    {
        $this->mutate($path, function (array &$node) {
            if (isset($node['not']) && is_array($node['not'])) {
                $node = $node['not'];
            }
        });
    }

    public function setLeafAttribute(string $path, ?string $attribute): void
    {
        $this->mutate($path, function (array &$node) use ($attribute) {
            $node['attribute'] = $attribute ?? '';
            $node['value'] = null;
        });
    }

    public function setLeafOperator(string $path, ?string $operator): void
    {
        $this->mutate($path, function (array &$node) use ($operator) {
            $node['operator'] = $operator ?? 'equals';
        });
    }

    public function setLeafValue(string $path, mixed $value): void
    {
        $this->mutate($path, function (array &$node) use ($value) {
            $node['value'] = $value;
        });
    }

    public function updatedTree(): void
    {
        $this->lastResult = null;
    }

    /**
     * Parse, validate, and load the edited JSON into the tree — lets a rule be
     * copied from another builder instance. Keeps the draft (and shows an error)
     * when the JSON is malformed or structurally invalid so it can be fixed.
     */
    public function applyJson(): void
    {
        $this->jsonError = null;
        $this->jsonSuccess = null;

        $decoded = json_decode($this->jsonDraft, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            $this->jsonError = 'Invalid JSON: '.json_last_error_msg();

            return;
        }

        $structureError = $this->validateRuleStructure($decoded);
        if ($structureError !== null) {
            $this->jsonError = $structureError;

            return;
        }

        $valueError = $this->validateRuleValues($decoded, $this->attributeDefinitions(), $this->operatorsByType());
        if ($valueError !== null) {
            $this->jsonError = $valueError;

            return;
        }

        $this->tree = $this->normalizeTree($decoded);
        $this->jsonDraft = $this->encodeTree($this->tree);
        $this->lastResult = null;
        $this->jsonSuccess = 'Rule applied.';
    }

    /** Discard draft edits and reload the JSON from the current tree. */
    public function resetJson(): void
    {
        $this->jsonError = null;
        $this->jsonSuccess = null;
        $this->jsonDraft = $this->encodeTree($this->normalizeTree($this->tree));
    }

    /**
     * Validate the shape of a rule tree: groups (and/or) hold a list of
     * conditions, a not-wrapper holds one condition, and a leaf has a string
     * attribute + operator.
     *
     * @param  array<string, mixed>  $node
     */
    private function validateRuleStructure(array $node, int $depth = 0): ?string
    {
        if ($depth > 25) {
            return 'Rule is nested too deeply.';
        }

        foreach (['and', 'or'] as $op) {
            if (array_key_exists($op, $node)) {
                if (count($node) !== 1) {
                    return "A \"{$op}\" group must not contain other keys.";
                }
                if (! is_array($node[$op]) || $node[$op] === []) {
                    return "A \"{$op}\" group must be a non-empty array of conditions.";
                }
                if (array_keys($node[$op]) !== range(0, count($node[$op]) - 1)) {
                    return "A \"{$op}\" group must be a list of conditions.";
                }
                foreach ($node[$op] as $child) {
                    if (! is_array($child)) {
                        return "Each item in a \"{$op}\" group must be an object.";
                    }
                    if ($error = $this->validateRuleStructure($child, $depth + 1)) {
                        return $error;
                    }
                }

                return null;
            }
        }

        if (array_key_exists('not', $node)) {
            if (count($node) !== 1 || ! is_array($node['not'])) {
                return 'A "not" wrapper must contain a single condition.';
            }

            return $this->validateRuleStructure($node['not'], $depth + 1);
        }

        if (! array_key_exists('attribute', $node) || ! is_string($node['attribute'])) {
            return 'Each condition needs a string "attribute".';
        }
        if (! array_key_exists('operator', $node) || ! is_string($node['operator'])) {
            return 'Each condition needs a string "operator".';
        }

        return null;
    }

    /**
     * Validate that every leaf references a known attribute and an operator that
     * is valid for that attribute's value type. Empty attributes (unconfigured
     * leaves) are allowed so the builder's default state round-trips.
     *
     * @param  array<string, mixed>  $node
     * @param  array<string, array<string, mixed>>  $attributes
     * @param  array<string, array<int, string>>  $operatorsByType
     */
    private function validateRuleValues(array $node, array $attributes, array $operatorsByType): ?string
    {
        foreach (['and', 'or'] as $op) {
            if (isset($node[$op])) {
                foreach ($node[$op] as $child) {
                    if (is_array($child) && ($error = $this->validateRuleValues($child, $attributes, $operatorsByType))) {
                        return $error;
                    }
                }

                return null;
            }
        }

        if (isset($node['not']) && is_array($node['not'])) {
            return $this->validateRuleValues($node['not'], $attributes, $operatorsByType);
        }

        $attribute = $node['attribute'] ?? '';
        if ($attribute === '') {
            return null;
        }

        if (! array_key_exists($attribute, $attributes)) {
            return "Unknown attribute \"{$attribute}\".";
        }

        $valueType = $attributes[$attribute]['valueType'] ?? 'any';
        $allowedOperators = array_values(array_unique(array_merge(
            $operatorsByType[$valueType] ?? [],
            $operatorsByType['any'] ?? [],
        )));

        $operator = $node['operator'] ?? '';
        if (! in_array($operator, $allowedOperators, true)) {
            return "Operator \"{$operator}\" is not valid for attribute \"{$attribute}\".";
        }

        return null;
    }

    public function evaluate(): void
    {
        $this->errorMessage = null;
        $this->lastResult = null;

        if (! $this->sampleSubjectId) {
            $this->errorMessage = 'Choose a sample subject first.';

            return;
        }

        try {
            $model = $this->subjectClass::query()->findOrFail($this->sampleSubjectId);
            $subject = $this->subjectClass === Lead::class
                ? new LeadRuleSubject($model)
                : new ClientRuleSubject($model);
            $this->lastResult = app(RuleEvaluator::class)->explain($this->tree ?? [], $subject);
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * The attribute keys available for the current subject (DB fields, derived
     * providers, and active custom fields), keyed by attribute key.
     *
     * @return array<string, array<string, mixed>>
     */
    private function attributeDefinitions(): array
    {
        $providers = app(AttributeProviderRegistry::class)->getCompatibleAttributes($this->subjectClass);
        $attributes = [];
        foreach ($providers as $provider) {
            $attributes[$provider->key()] = [
                'label' => $provider->key(),
                'description' => $provider->describe(),
                'valueType' => $provider->valueType(),
                'category' => method_exists($provider, 'category') ? $provider->category() : 'derived',
            ];
        }

        $customCodes = CustomField::query()
            ->where('model_type', $this->subjectClass)
            ->where('is_active', true)
            ->whereNotIn('type', ['file'])
            ->orderBy('position')
            ->pluck('type', 'code');

        $prefix = $this->subjectClass === Lead::class ? 'lead.custom.' : 'client.custom.';
        foreach ($customCodes as $code => $type) {
            $valueType = match ($type) {
                'number' => 'number',
                'boolean' => 'boolean',
                'date', 'datetime' => 'date',
                'multiselect' => 'array',
                default => 'string',
            };
            $attributes["{$prefix}{$code}"] = [
                'label' => "{$prefix}{$code}",
                'description' => "Custom field {$code}",
                'valueType' => $valueType,
                'category' => 'custom',
            ];
        }

        ksort($attributes);

        return $attributes;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function operatorsByType(): array
    {
        $operatorRegistry = app(OperatorRegistry::class);

        $operatorsByType = [];
        foreach (['string', 'number', 'boolean', 'date', 'array', 'any'] as $type) {
            $operatorsByType[$type] = $operatorRegistry->compatibleWith($type);
        }

        return $operatorsByType;
    }

    public function with(): array
    {
        $attributes = $this->attributeDefinitions();
        $operatorsByType = $this->operatorsByType();

        $sampleOptions = $this->subjectClass::query()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn ($r) => [$r->getKey() => "#{$r->getKey()} — ".($r->email ?? 'no email')])
            ->all();

        $renderTree = $this->normalizeTree($this->tree);

        return [
            'attributes' => $attributes,
            'operatorsByType' => $operatorsByType,
            'sampleOptions' => $sampleOptions,
            'renderTree' => $renderTree,
        ];
    }

    private function mutate(string $path, callable $callback): void
    {
        $tree = $this->normalizeTree($this->tree);
        $ref = &$tree;

        if ($path !== '') {
            foreach (explode('.', $path) as $segment) {
                if ($segment === '') {
                    continue;
                }
                if (isset($ref['and'])) {
                    $ref = &$ref['and'][(int) $segment];
                } elseif (isset($ref['or'])) {
                    $ref = &$ref['or'][(int) $segment];
                } elseif (isset($ref['not'])) {
                    $ref = &$ref['not'];
                } else {
                    return;
                }
            }
        }

        $callback($ref);
        unset($ref);
        $this->tree = $tree;
        $this->jsonDraft = $this->encodeTree($tree);
        $this->lastResult = null;
        $this->jsonError = null;
        $this->jsonSuccess = null;
    }
};
?>

<style>
    [x-cloak] { display: none !important; }
    .fxcrm-rule-builder {
        display: block;
    }
    .fxcrm-leaf-row {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
        align-items: start;
    }
    @media (min-width: 640px) {
        .fxcrm-leaf-row {
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1.2fr) auto;
        }
    }
</style>
<div class="fxcrm-rule-builder" x-data="{ previewOpen: false, jsonOpen: false }">
    <div style="position: relative; background: rgba(107,114,128,0.04); border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; padding: 1rem;">
        <button type="button"
                x-on:click="previewOpen = true"
                style="position: absolute; top: 0.75rem; right: 0.75rem; z-index: 1; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.375rem 0.75rem; border-radius: 0.375rem; background: #10b981; color: white; border: 0; font-weight: 600; font-size: 0.8rem; cursor: pointer;">
            Live preview
        </button>
        @include('partials.rule-builder-node', [
            'node' => $renderTree,
            'path' => '',
            'depth' => 0,
            'attributes' => $attributes,
            'operatorsByType' => $operatorsByType,
        ])

        <div style="margin-top: 0.75rem;">
            <button type="button" x-on:click="jsonOpen = ! jsonOpen"
                    style="cursor: pointer; font-size: 0.75rem; color: rgb(107 114 128); background: transparent; border: 0; padding: 0; display: inline-flex; align-items: center; gap: 0.3rem;">
                <span x-text="jsonOpen ? '▾' : '▸'"></span> JSON (import / export)
            </button>
            <div x-show="jsonOpen" x-cloak style="margin-top: 0.5rem;">
                <textarea wire:model="jsonDraft" rows="8" spellcheck="false"
                          style="width: 100%; font-family: ui-monospace, monospace; font-size: 0.72rem; line-height: 1.4; padding: 0.6rem; border-radius: 0.375rem; border: 1px solid rgba(107,114,128,0.3); background: rgba(15,23,42,0.04);"></textarea>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; flex-wrap: wrap;">
                    <button type="button" wire:click="applyJson"
                            style="padding: 0.3rem 0.7rem; border-radius: 0.375rem; background: #10b981; color: white; border: 0; font-weight: 600; font-size: 0.75rem; cursor: pointer;">
                        Apply JSON
                    </button>
                    <button type="button" wire:click="resetJson"
                            style="padding: 0.3rem 0.7rem; border-radius: 0.375rem; background: rgba(107,114,128,0.15); border: 0; font-size: 0.75rem; cursor: pointer;">
                        Reset
                    </button>
                    <span style="font-size: 0.7rem; color: rgb(107 114 128);">Paste a rule from another builder, then Apply.</span>
                </div>
                @if ($jsonError)
                    <div style="margin-top: 0.5rem; padding: 0.4rem 0.6rem; border-radius: 0.375rem; background: rgba(239,68,68,0.12); color: rgb(185 28 28); font-size: 0.72rem;">
                        {{ $jsonError }}
                    </div>
                @elseif ($jsonSuccess)
                    <div style="margin-top: 0.5rem; padding: 0.4rem 0.6rem; border-radius: 0.375rem; background: rgba(16,185,129,0.12); color: rgb(4 120 87); font-size: 0.72rem;">
                        {{ $jsonSuccess }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Live preview modal --}}
    <div x-show="previewOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; padding: 1rem;">
        <div x-on:click="previewOpen = false"
             style="position: absolute; inset: 0; background: rgba(15,23,42,0.5);"></div>

        <div class="dark:!bg-gray-900"
             style="position: relative; width: 100%; max-width: 32rem; max-height: 85vh; overflow-y: auto; background: white; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 20px 50px rgba(0,0,0,0.3);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                <h4 style="font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Live preview</h4>
                <button type="button" x-on:click="previewOpen = false"
                        style="background: rgba(107,114,128,0.12); border: 0; border-radius: 0.375rem; padding: 0.25rem 0.5rem; cursor: pointer; font-size: 0.9rem; line-height: 1;">×</button>
            </div>

            <label style="display: block; font-size: 0.75rem; margin-bottom: 0.25rem;">Sample subject</label>
            <select wire:model="sampleSubjectId" style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.375rem; border: 1px solid rgba(107,114,128,0.3); margin-bottom: 0.75rem;">
                <option value="">— pick one —</option>
                @foreach ($sampleOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>

            <button type="button"
                    wire:click="evaluate"
                    style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.375rem; background: #10b981; color: white; border: 0; font-weight: 600; cursor: pointer;">
                Evaluate
            </button>

            @if ($errorMessage)
                <div style="margin-top: 0.75rem; padding: 0.5rem 0.75rem; border-radius: 0.375rem; background: rgba(239,68,68,0.12); color: rgb(220 38 38); font-size: 0.75rem;">
                    {{ $errorMessage }}
                </div>
            @endif

            @if ($lastResult && ! isset($lastResult['error']))
                <div style="margin-top: 1rem;">
                    <div style="padding: 0.5rem 0.75rem; border-radius: 0.375rem; background: {{ $lastResult['result'] ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' }}; color: {{ $lastResult['result'] ? '#047857' : '#b91c1c' }}; text-align: center; font-weight: 700;">
                        {{ $lastResult['result'] ? 'TRUE' : 'FALSE' }}
                    </div>
                    <div class="overflow-x-auto" style="margin-top: 0.75rem;">
                        <table style="width: 100%; font-size: 0.7rem;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 1px solid rgba(107,114,128,0.3);">
                                    <th>Attr</th>
                                    <th>Op</th>
                                    <th>Actual</th>
                                    <th>✓</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lastResult['leaves'] ?? [] as $leaf)
                                    <tr style="border-bottom: 1px solid rgba(107,114,128,0.15);">
                                        <td><code>{{ $leaf['attribute'] ?? '—' }}</code></td>
                                        <td><code>{{ $leaf['operator'] ?? '—' }}</code></td>
                                        <td><code>{{ json_encode($leaf['actual'] ?? null) }}</code></td>
                                        <td style="color: {{ ($leaf['result'] ?? false) ? '#10b981' : '#ef4444' }};">
                                            {{ ($leaf['result'] ?? false) ? '✓' : '✗' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
