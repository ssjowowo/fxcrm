<?php

use App\Models\CustomField;
use App\Models\ModelLayout;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $modelType;

    public string $context = 'form';

    public ?string $role = null;

    public array $sections = [];

    public ?int $previewRecordId = null;

    public bool $dirty = false;

    public function mount(string $modelType, string $context = 'form', ?string $role = null): void
    {
        $this->modelType = $modelType;
        $this->context = $context;
        $this->role = $role;
        $this->loadLayout();
    }

    public function loadLayout(): void
    {
        $tenant = Filament::getTenant();
        $layout = ModelLayout::query()
            ->where('model_type', $this->modelType)
            ->where('context', $this->context)
            ->where('role', $this->role)
            ->whereIn('brand_id', array_filter([$tenant?->getKey(), null], fn ($v) => $v !== false))
            ->orderByDesc('brand_id')
            ->first();

        $schema = $layout?->schema_json ?? ['sections' => []];
        $this->sections = $this->normaliseSections($schema['sections'] ?? []);
        $this->dirty = false;
    }

    public function changeTarget(?string $modelType = null, ?string $context = null, ?string $role = null): void
    {
        if ($modelType !== null) {
            $this->modelType = $modelType;
        }
        if ($context !== null) {
            $this->context = $context;
        }
        $this->role = $role;
        $this->previewRecordId = null;
        $this->loadLayout();
    }

    public function addSection(): void
    {
        $this->sections[] = [
            'code' => 'section_'.(count($this->sections) + 1),
            'label_translatable_json' => ['en' => 'New section'],
            'columns' => 2,
            'fields' => [],
        ];
        $this->dirty = true;
    }

    public function removeSection(int $index): void
    {
        array_splice($this->sections, $index, 1);
        $this->sections = array_values($this->sections);
        $this->dirty = true;
    }

    public function updateSectionLabel(int $index, string $value, string $locale = 'en'): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }
        $this->sections[$index]['label_translatable_json'][$locale] = $value;
        $this->dirty = true;
    }

    public function updateSectionCode(int $index, string $value): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }
        $this->sections[$index]['code'] = trim($value) === '' ? 'section_'.($index + 1) : trim($value);
        $this->dirty = true;
    }

    public function updateSectionColumns(int $index, int $columns): void
    {
        if (! isset($this->sections[$index])) {
            return;
        }
        $this->sections[$index]['columns'] = max(1, min(4, $columns));
        $this->dirty = true;
    }

    public function removeField(int $sectionIndex, int $fieldIndex): void
    {
        if (! isset($this->sections[$sectionIndex]['fields'][$fieldIndex])) {
            return;
        }
        array_splice($this->sections[$sectionIndex]['fields'], $fieldIndex, 1);
        $this->sections[$sectionIndex]['fields'] = array_values($this->sections[$sectionIndex]['fields']);
        $this->dirty = true;
    }

    #[On('layout:reorder-sections')]
    public function reorderSections(array $order): void
    {
        $newOrder = [];
        foreach ($order as $fromIndex) {
            if (isset($this->sections[(int) $fromIndex])) {
                $newOrder[] = $this->sections[(int) $fromIndex];
            }
        }
        if (count($newOrder) === count($this->sections)) {
            $this->sections = $newOrder;
            $this->dirty = true;
        }
    }

    #[On('layout:move-field')]
    public function moveField(string $fieldCode, int $fromSectionIndex, int $toSectionIndex, int $newPosition, bool $fromPalette = false): void
    {
        if (! $fromPalette) {
            if (! isset($this->sections[$fromSectionIndex])) {
                return;
            }
            $current = $this->sections[$fromSectionIndex]['fields'] ?? [];
            $pos = array_search($fieldCode, $current, true);
            if ($pos !== false) {
                array_splice($current, $pos, 1);
                $this->sections[$fromSectionIndex]['fields'] = array_values($current);
            }
        }

        if (! isset($this->sections[$toSectionIndex])) {
            return;
        }

        $target = $this->sections[$toSectionIndex]['fields'] ?? [];
        if (in_array($fieldCode, $target, true) && $fromPalette) {
            return;
        }
        array_splice($target, $newPosition, 0, [$fieldCode]);
        $this->sections[$toSectionIndex]['fields'] = array_values($target);
        $this->dirty = true;
    }

    public function save(): void
    {
        $tenant = Filament::getTenant();

        $payload = [
            'sections' => $this->normaliseSections($this->sections),
        ];

        ModelLayout::query()->updateOrCreate(
            [
                'brand_id' => $tenant?->getKey(),
                'model_type' => $this->modelType,
                'context' => $this->context,
                'role' => $this->role,
            ],
            [
                'schema_json' => $payload,
                'is_default' => false,
            ],
        );

        $this->dirty = false;
        Notification::make()->title('Layout published')->success()->send();
    }

    #[Computed]
    public function availableFields(): \Illuminate\Support\Collection
    {
        $tenant = Filament::getTenant();
        $assigned = collect($this->sections)->flatMap(fn ($s) => $s['fields'] ?? [])->all();

        return CustomField::query()
            ->where('model_type', $this->modelType)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$tenant?->getKey(), null], fn ($v) => $v !== false))
            ->orderBy('position')
            ->get()
            ->reject(fn (CustomField $f) => in_array($f->code, $assigned, true))
            ->values();
    }

    #[Computed]
    public function fieldMetaByCode(): array
    {
        $tenant = Filament::getTenant();

        return CustomField::query()
            ->where('model_type', $this->modelType)
            ->whereIn('brand_id', array_filter([$tenant?->getKey(), null], fn ($v) => $v !== false))
            ->get()
            ->keyBy('code')
            ->map(fn (CustomField $f) => [
                'code' => $f->code,
                'type' => $f->type,
                'label' => $f->label(),
                'required' => (bool) $f->is_required,
                'column_span' => max(1, (int) ($f->column_span ?? 1)),
            ])
            ->all();
    }

    #[Computed]
    public function previewRecord(): ?\Illuminate\Database\Eloquent\Model
    {
        if (! $this->previewRecordId) {
            return null;
        }
        try {
            return $this->modelType::query()->find($this->previewRecordId);
        } catch (\Throwable) {
            return null;
        }
    }

    #[Computed]
    public function sampleOptions(): array
    {
        try {
            return $this->modelType::query()
                ->orderByDesc('id')
                ->limit(20)
                ->get()
                ->mapWithKeys(fn ($r) => [
                    $r->getKey() => '#'.$r->getKey().' — '.($r->email ?? $r->title ?? $r->name ?? 'record'),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function normaliseSections(array $sections): array
    {
        return array_values(array_map(function ($section, $i) {
            return [
                'code' => $section['code'] ?? ('section_'.($i + 1)),
                'label_translatable_json' => is_array($section['label_translatable_json'] ?? null)
                    ? $section['label_translatable_json']
                    : ['en' => $section['label_translatable_json'] ?? 'Untitled'],
                'columns' => (int) ($section['columns'] ?? 2),
                'fields' => array_values($section['fields'] ?? []),
            ];
        }, $sections, array_keys($sections)));
    }
};
?>

<style>
    .fxcrm-lb-shell {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    .fxcrm-lb-header {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }
    .fxcrm-lb-header-actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .fxcrm-lb-section-header {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
        align-items: center;
        margin-bottom: 0.75rem;
    }
    .fxcrm-lb-field-grid,
    .fxcrm-lb-preview-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    .fxcrm-lb-field-grid {
        padding: 0.5rem;
        border: 2px dashed rgba(107,114,128,0.2);
        border-radius: 0.375rem;
        min-height: 3rem;
    }
    .fxcrm-lb-main {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        min-width: 0;
    }
    @media (min-width: 640px) {
        .fxcrm-lb-shell {
            grid-template-columns: 14rem minmax(0, 1fr);
        }
        .fxcrm-lb-header {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
        .fxcrm-lb-section-header {
            grid-template-columns: auto 1fr 6rem 6rem auto;
        }
        .fxcrm-lb-field-grid {
            grid-template-columns: repeat(var(--cols, 1), minmax(0, 1fr));
        }
        .fxcrm-lb-preview-grid {
            grid-template-columns: repeat(var(--preview-cols, 1), minmax(0, 1fr));
        }
        .fxcrm-lb-aside-palette {
            position: sticky;
            top: 1rem;
            align-self: start;
        }
    }
</style>
<div id="fxcrm-layout-builder"
     wire:key="layout-builder-{{ $modelType }}-{{ $context }}-{{ $role ?? 'all' }}"
     x-data
     x-init="window.fxcrmInitLayoutBuilder($el, $wire)">

    <div class="fxcrm-lb-shell">

        {{-- ============ Palette ============ --}}
        <aside class="fxcrm-lb-aside-palette" style="background: rgba(107,114,128,0.04); border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; padding: 0.75rem;">
            <h4 style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem;">
                Available fields
            </h4>

            <div data-palette
                 style="display: flex; flex-direction: column; gap: 0.25rem; min-height: 3rem;">
                @forelse ($this->availableFields as $field)
                    <div data-field-code="{{ $field->code }}"
                         data-field-type="{{ $field->type }}"
                         class="fxcrm-palette-item"
                         style="cursor: grab; padding: 0.375rem 0.5rem; background: white; border: 1px solid rgba(107,114,128,0.25); border-radius: 0.25rem; font-size: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                        <span><strong>{{ $field->label() }}</strong> <code style="color: rgb(107 114 128); font-size: 0.65rem;">{{ $field->code }}</code></span>
                        <span style="font-size: 0.6rem; padding: 0.05rem 0.35rem; background: rgba(59,130,246,0.15); border-radius: 0.25rem; color: rgb(29 78 216);">{{ $field->type }}</span>
                    </div>
                @empty
                    <p style="font-size: 0.7rem; color: rgb(107 114 128); padding: 0.5rem 0;">
                        All custom fields are placed. Create more under Custom Fields.
                    </p>
                @endforelse
            </div>
        </aside>

        {{-- ============ Canvas + Preview wrapper ============ --}}
        <div class="fxcrm-lb-main">
        <div>
            <div class="fxcrm-lb-header">
                <h3 style="font-weight: 600;">Layout canvas</h3>
                <div class="fxcrm-lb-header-actions">
                    @if ($dirty)
                        <span style="font-size: 0.7rem; color: rgb(217 119 6); padding: 0.25rem 0.5rem; background: rgba(245,158,11,0.12); border-radius: 0.25rem;">unsaved changes</span>
                    @endif
                    <button type="button" wire:click="addSection"
                            style="padding: 0.375rem 0.75rem; background: rgba(59,130,246,0.15); color: rgb(29 78 216); border: 0; border-radius: 0.375rem; cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                        + Add section
                    </button>
                    <button type="button" wire:click="save"
                            style="padding: 0.375rem 0.75rem; background: #10b981; color: white; border: 0; border-radius: 0.375rem; cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                        Publish
                    </button>
                </div>
            </div>

            <div data-sections-container style="display: flex; flex-direction: column; gap: 0.75rem; min-height: 6rem;">
                @forelse ($sections as $sectionIndex => $section)
                    <section data-section-index="{{ $sectionIndex }}"
                             wire:key="layout-section-{{ $sectionIndex }}-{{ $section['code'] }}"
                             style="background: white; border: 1px solid rgba(107,114,128,0.25); border-radius: 0.5rem; padding: 0.75rem;"
                             class="dark:!bg-gray-800 dark:!border-gray-700">

                        <header class="fxcrm-lb-section-header">
                            <button type="button" class="fxcrm-section-handle"
                                    title="Drag to reorder"
                                    style="cursor: grab; padding: 0.25rem 0.5rem; background: rgba(107,114,128,0.15); border: 0; border-radius: 0.25rem; font-size: 0.85rem;">
                                ≡
                            </button>
                            <input type="text"
                                   value="{{ $section['label_translatable_json']['en'] ?? '' }}"
                                   wire:change="updateSectionLabel({{ $sectionIndex }}, $event.target.value)"
                                   placeholder="Section label"
                                   style="padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.85rem; font-weight: 600;">
                            <input type="text"
                                   value="{{ $section['code'] }}"
                                   wire:change="updateSectionCode({{ $sectionIndex }}, $event.target.value)"
                                   placeholder="code"
                                   style="padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.75rem; font-family: monospace;">
                            <select x-on:change="$wire.updateSectionColumns({{ $sectionIndex }}, parseInt($event.target.value, 10))"
                                    style="padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.75rem;">
                                @foreach ([1, 2, 3, 4] as $cols)
                                    <option value="{{ $cols }}" @selected(($section['columns'] ?? 2) === $cols)>{{ $cols }} col{{ $cols > 1 ? 's' : '' }}</option>
                                @endforeach
                            </select>
                            <button type="button"
                                    wire:click="removeSection({{ $sectionIndex }})"
                                    wire:confirm="Remove this section? Fields will return to the palette."
                                    style="background: rgba(239,68,68,0.12); color: rgb(185 28 28); border: 0; border-radius: 0.25rem; padding: 0.25rem 0.5rem; cursor: pointer; font-size: 0.75rem;">
                                ×
                            </button>
                        </header>

                        <div data-fields-container
                             data-section-index="{{ $sectionIndex }}"
                             class="fxcrm-lb-field-grid"
                             style="--cols: {{ $section['columns'] }};">

                            @forelse ($section['fields'] as $fieldIndex => $fieldCode)
                                @php
                                    $meta = $this->fieldMetaByCode[$fieldCode] ?? null;
                                    $fieldSpan = min($meta['column_span'] ?? 1, $section['columns']);
                                @endphp
                                <div data-field-code="{{ $fieldCode }}"
                                     data-field-index="{{ $fieldIndex }}"
                                     wire:key="layout-field-{{ $sectionIndex }}-{{ $fieldCode }}"
                                     class="fxcrm-field-card"
                                     style="grid-column: span {{ $fieldSpan }} / span {{ $fieldSpan }}; cursor: grab; background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.3); border-radius: 0.25rem; padding: 0.375rem 0.5rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem;">
                                    <span>
                                        <strong>{{ $meta['label'] ?? $fieldCode }}</strong>
                                        @if ($meta && $meta['required'])
                                            <span style="color: rgb(220 38 38);">*</span>
                                        @endif
                                        @if ($fieldSpan > 1)
                                            <span style="margin-left: 0.25rem; padding: 0.05rem 0.3rem; background: rgba(59,130,246,0.2); border-radius: 0.25rem; font-size: 0.6rem; color: rgb(29 78 216);">span {{ $fieldSpan }}</span>
                                        @endif
                                        <br>
                                        <code style="color: rgb(107 114 128); font-size: 0.65rem;">{{ $fieldCode }}</code>
                                    </span>
                                    <button type="button"
                                            wire:click="removeField({{ $sectionIndex }}, {{ $fieldIndex }})"
                                            title="Remove from layout"
                                            style="background: transparent; color: rgb(185 28 28); border: 0; cursor: pointer; font-size: 0.85rem; padding: 0 0.25rem;">
                                        ×
                                    </button>
                                </div>
                            @empty
                                <div style="grid-column: 1 / -1; text-align: center; color: rgb(107 114 128); font-size: 0.75rem; padding: 0.75rem 0;">
                                    Drop fields here from the palette.
                                </div>
                            @endforelse
                        </div>
                    </section>
                @empty
                    <div style="text-align: center; padding: 2rem; color: rgb(107 114 128); border: 2px dashed rgba(107,114,128,0.3); border-radius: 0.5rem;">
                        No sections yet. Click "+ Add section" to start.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ============ Preview (below canvas) ============ --}}
        <aside style="background: rgba(107,114,128,0.04); border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; padding: 0.75rem;">
            <h4 style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem;">
                Live preview
            </h4>

            <label style="display: block; font-size: 0.7rem; color: rgb(107 114 128); margin-bottom: 0.25rem;">Sample record</label>
            <select wire:model.live="previewRecordId"
                    style="width: 100%; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid rgba(107,114,128,0.3); font-size: 0.75rem; margin-bottom: 0.75rem;">
                <option value="">— none (placeholders) —</option>
                @foreach ($this->sampleOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>

            <div style="display: flex; flex-direction: column; gap: 0.75rem; max-height: 32rem; overflow-y: auto;">
                @forelse ($sections as $section)
                    <div style="border: 1px solid rgba(107,114,128,0.25); border-radius: 0.375rem; padding: 0.5rem; background: white;" class="dark:!bg-gray-800 dark:!border-gray-700">
                        <div style="font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.5rem;">
                            {{ $section['label_translatable_json']['en'] ?? $section['code'] }}
                        </div>
                        @if (empty($section['fields']))
                            <p style="font-size: 0.65rem; color: rgb(107 114 128);">(empty)</p>
                        @else
                            @php $previewCols = max(1, (int) ($section['columns'] ?? 1)); @endphp
                            <div class="fxcrm-lb-preview-grid" style="--preview-cols: {{ $previewCols }};">
                                @foreach ($section['fields'] as $fieldCode)
                                    @php
                                        $meta = $this->fieldMetaByCode[$fieldCode] ?? null;
                                        $record = $this->previewRecord;
                                        $value = $record && method_exists($record, 'customField') ? $record->customField($fieldCode) : null;
                                        $previewSpan = min($meta['column_span'] ?? 1, $previewCols);
                                    @endphp
                                    <div style="grid-column: span {{ $previewSpan }} / span {{ $previewSpan }};">
                                        <label style="display: block; font-size: 0.65rem; color: rgb(107 114 128); margin-bottom: 0.125rem;">
                                            {{ $meta['label'] ?? $fieldCode }}
                                            @if ($meta && $meta['required'])
                                                <span style="color: rgb(220 38 38);">*</span>
                                            @endif
                                        </label>
                                        <div style="padding: 0.25rem 0.4rem; background: rgba(107,114,128,0.06); border: 1px solid rgba(107,114,128,0.2); border-radius: 0.25rem; font-size: 0.7rem; min-height: 1.4rem;">
                                            @if ($value !== null && $value !== '')
                                                <span>{{ is_scalar($value) ? $value : json_encode($value) }}</span>
                                            @else
                                                <span style="color: rgb(156 163 175); font-style: italic;">{{ $meta['type'] ?? 'text' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p style="font-size: 0.7rem; color: rgb(107 114 128);">Add a section to see the preview.</p>
                @endforelse
            </div>
        </aside>
        </div>
    </div>
</div>
