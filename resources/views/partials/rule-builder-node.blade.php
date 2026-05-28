@php
    $isGroup = isset($node['and']) || isset($node['or']);
    $isNot = isset($node['not']) && ! $isGroup;
    $accentColour = isset($node['and']) ? '#3b82f6' : (isset($node['or']) ? '#f59e0b' : '#9ca3af');
@endphp

@if ($isGroup)
    @php $op = isset($node['and']) ? 'and' : 'or'; @endphp
    <div wire:key="rb-grp-{{ $path }}" style="border-left: 3px solid {{ $accentColour }}; padding-left: 0.75rem; margin: 0.5rem 0;">
        <div wire:key="rb-bar-{{ $path }}" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
            <button type="button"
                    wire:click="toggleGroupOp('{{ $path }}')"
                    style="padding: 0.125rem 0.625rem; border-radius: 0.25rem; background: {{ $accentColour }}; color: white; border: 0; cursor: pointer; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.06em;">
                {{ strtoupper($op) }}
            </button>
            <button type="button" wire:click="addLeaf('{{ $path }}')"
                    style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(107,114,128,0.15); border: 0; cursor: pointer; font-size: 0.7rem;">
                + condition
            </button>
            <button type="button" wire:click="addGroup('{{ $path }}', 'and')"
                    style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(59,130,246,0.15); border: 0; cursor: pointer; font-size: 0.7rem;">
                + AND group
            </button>
            <button type="button" wire:click="addGroup('{{ $path }}', 'or')"
                    style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(245,158,11,0.15); border: 0; cursor: pointer; font-size: 0.7rem;">
                + OR group
            </button>
            <button type="button" wire:click="wrapInNot('{{ $path }}')"
                    style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(107,114,128,0.1); border: 0; cursor: pointer; font-size: 0.7rem;">
                wrap NOT
            </button>
            @if ($path !== '')
                <button type="button" wire:click="removeNode('{{ $path }}')"
                        style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(239,68,68,0.15); color: rgb(185 28 28); border: 0; cursor: pointer; font-size: 0.7rem; margin-left: auto;">
                    remove group
                </button>
            @endif
        </div>

        @foreach ($node[$op] as $i => $child)
            @include('partials.rule-builder-node', [
                'node' => $child,
                'path' => $path === '' ? (string) $i : $path.'.'.$i,
                'depth' => ($depth ?? 0) + 1,
                'attributes' => $attributes,
                'operatorsByType' => $operatorsByType,
            ])
        @endforeach
    </div>
@elseif ($isNot)
    <div wire:key="rb-not-{{ $path }}" style="border-left: 3px solid #ef4444; padding-left: 0.75rem; margin: 0.5rem 0;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
            <span style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: #ef4444; color: white; font-weight: 700; font-size: 0.75rem;">NOT</span>
            <button type="button" wire:click="unwrapNot('{{ $path }}')"
                    style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(107,114,128,0.15); border: 0; cursor: pointer; font-size: 0.7rem;">
                unwrap
            </button>
            @if ($path !== '')
                <button type="button" wire:click="removeNode('{{ $path }}')"
                        style="padding: 0.125rem 0.5rem; border-radius: 0.25rem; background: rgba(239,68,68,0.15); color: rgb(185 28 28); border: 0; cursor: pointer; font-size: 0.7rem; margin-left: auto;">
                    remove
                </button>
            @endif
        </div>
        @include('partials.rule-builder-node', [
            'node' => $node['not'],
            'path' => $path === '' ? 'not' : $path.'.not',
            'depth' => ($depth ?? 0) + 1,
            'attributes' => $attributes,
            'operatorsByType' => $operatorsByType,
        ])
    </div>
@else
    @php
        $attrKey = $node['attribute'] ?? '';
        $valueType = $attrKey !== '' ? ($attributes[$attrKey]['valueType'] ?? 'any') : null;

        $allowedOps = $valueType === null
            ? []
            : array_values(array_unique(array_merge(
                $operatorsByType[$valueType] ?? [],
                $operatorsByType['any'] ?? [],
            )));
        sort($allowedOps);
        $operator = $node['operator'] ?? 'equals';
        $noValueOps = ['is_null', 'is_not_null', 'is_true', 'is_false'];
        $multiValueOps = ['in', 'not_in'];
        $rangeOps = ['between'];
        $dateOps = ['within_last_days', 'within_last_hours', 'older_than_days'];
    @endphp
    <div wire:key="rb-leaf-{{ $path }}" class="fxcrm-leaf-row dark:!bg-gray-800 dark:!border-gray-700"
         style="padding: 0.5rem; background: white; border: 1px solid rgba(107,114,128,0.2); border-radius: 0.375rem; margin: 0.25rem 0;">

        @php
            $grouped = collect($attributes)->groupBy(fn ($meta) => $meta['category'] ?? 'derived', preserveKeys: true);
            $groupOrder = ['field' => 'Fields', 'derived' => 'Derived values', 'custom' => 'Custom fields'];
        @endphp
        <select x-on:change="$wire.setLeafAttribute('{{ $path }}', $event.target.value)"
                style="padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            <option value="" @selected($attrKey === '')>— attribute —</option>
            @foreach ($groupOrder as $cat => $label)
                @if ($grouped->has($cat))
                    <optgroup label="{{ $label }}">
                        @foreach ($grouped->get($cat)->sortKeys() as $key => $meta)
                            <option value="{{ $key }}" @selected($attrKey === $key)>{{ $meta['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select>

        <select x-on:change="$wire.setLeafOperator('{{ $path }}', $event.target.value)"
                style="padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @if ($attrKey === '')
                <option value="">— pick attribute first —</option>
            @else
                @foreach ($allowedOps as $opCode)
                    <option value="{{ $opCode }}" @selected($operator === $opCode)>{{ $opCode }}</option>
                @endforeach
            @endif
        </select>

        <div>
            @if (in_array($operator, $noValueOps, true))
                <span style="font-size: 0.75rem; color: rgb(107 114 128);">no value</span>
            @elseif (in_array($operator, $multiValueOps, true))
                <input type="text"
                       value="{{ is_array($node['value'] ?? null) ? implode(',', $node['value']) : ($node['value'] ?? '') }}"
                       x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value.split(',').map(s => s.trim()).filter(s => s !== ''))"
                       placeholder="comma-separated"
                       style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @elseif (in_array($operator, $rangeOps, true))
                <input type="text"
                       value="{{ is_array($node['value'] ?? null) ? implode(',', $node['value']) : ($node['value'] ?? '') }}"
                       x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value.split(',').map(s => s.trim()))"
                       placeholder="min,max"
                       style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @elseif (in_array($operator, $dateOps, true) || $valueType === 'number')
                <input type="number"
                       value="{{ $node['value'] ?? '' }}"
                       x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value === '' ? null : Number($event.target.value))"
                       style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @elseif ($valueType === 'boolean')
                <select x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value === '1')"
                        style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
                    <option value="1" @selected(($node['value'] ?? false) === true || ($node['value'] ?? '') === '1')>true</option>
                    <option value="0" @selected(($node['value'] ?? null) === false || ($node['value'] ?? '') === '0')>false</option>
                </select>
            @elseif ($valueType === 'date')
                <input type="date"
                       value="{{ $node['value'] ?? '' }}"
                       x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value)"
                       style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @else
                <input type="text"
                       value="{{ $node['value'] ?? '' }}"
                       x-on:change="$wire.setLeafValue('{{ $path }}', $event.target.value)"
                       style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.8rem;">
            @endif
        </div>

        <button type="button"
                wire:click="removeNode('{{ $path }}')"
                title="Remove condition"
                style="background: rgba(239,68,68,0.12); color: rgb(185 28 28); border: 0; border-radius: 0.25rem; padding: 0.25rem 0.5rem; cursor: pointer; font-size: 0.75rem;">
            ×
        </button>
    </div>
@endif
