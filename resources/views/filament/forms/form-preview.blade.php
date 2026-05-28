@php
    $fields = $fields ?? [];
    $structure = $structure ?? [];
    $byCode = collect($fields)->keyBy('field_code');
    $steps = $structure['steps'] ?? [];

    $box = 'border:1px solid rgba(107,114,128,0.35);border-radius:0.375rem;padding:0.45rem 0.6rem;font-size:0.8rem;color:rgb(107 114 128);background:rgba(107,114,128,0.06);';

    $renderField = function (array $f) use ($box): string {
        $type = $f['type'] ?? 'text';
        $label = e($f['label']['en'] ?? ($f['field_code'] ?? 'field'));
        $required = (bool) ($f['is_required'] ?? false);
        $helper = $f['helper_text']['en'] ?? null;
        $mapping = $f['mapping'] ?? null;
        $options = $f['options'] ?? [];

        $req = $required ? '<span style="color:#ef4444;"> *</span>' : '';
        $map = $mapping ? '<span style="font-weight:500;font-size:0.7rem;color:#0ea5e9;margin-left:0.4rem;">&rarr; '.e($mapping).'</span>' : '';

        $chips = '';
        foreach ($options as $opt) {
            $chips .= '<span style="font-size:0.7rem;padding:0.1rem 0.4rem;border-radius:0.25rem;background:rgba(14,165,233,0.12);color:#0ea5e9;">'.e($opt['label'] ?? ($opt['value'] ?? '')).'</span>';
        }
        $chipsWrap = $chips !== '' ? '<div style="margin-top:0.3rem;display:flex;flex-wrap:wrap;gap:0.3rem;">'.$chips.'</div>' : '';

        $control = match ($type) {
            'textarea' => '<div style="'.$box.'height:3.5rem;"></div>',
            'boolean' => '<div style="display:inline-flex;align-items:center;gap:0.4rem;"><span style="width:2rem;height:1.1rem;border-radius:999px;background:rgba(107,114,128,0.35);display:inline-block;"></span><span style="font-size:0.75rem;color:rgb(107 114 128);">Off / On</span></div>',
            'select', 'multiselect' => '<div style="'.$box.'">'.($type === 'multiselect' ? 'Select one or more&hellip;' : 'Select&hellip;').'</div>'.$chipsWrap,
            'file' => '<div style="border:1px dashed rgba(107,114,128,0.5);border-radius:0.375rem;padding:0.8rem;text-align:center;font-size:0.75rem;color:rgb(107 114 128);">Drag &amp; drop a file</div>',
            'date' => '<div style="'.$box.'">yyyy-mm-dd</div>',
            'datetime' => '<div style="'.$box.'">yyyy-mm-dd hh:mm</div>',
            'address' => '<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.4rem;">'
                .'<div style="'.$box.'grid-column:span 2;">Country</div>'
                .'<div style="'.$box.'">Address line 1</div>'
                .'<div style="'.$box.'">Address line 2</div>'
                .'<div style="'.$box.'">City</div>'
                .'<div style="'.$box.'">Postal code</div>'
                .'</div>',
            default => '<div style="'.$box.'">'.e($f['config']['placeholder'] ?? ucfirst($type)).'</div>',
        };

        $help = $helper ? '<div style="font-size:0.7rem;color:rgb(107 114 128);margin-top:0.25rem;">'.e($helper).'</div>' : '';

        return '<div style="margin-bottom:0.85rem;">'
            .'<div style="font-weight:600;font-size:0.8rem;margin-bottom:0.25rem;">'.$label.$req.$map.'</div>'
            .$control.$help.'</div>';
    };

    $renderSection = function (array $section) use ($byCode, $renderField): string {
        $cols = max(1, (int) ($section['columns'] ?? 2));
        $inner = '';
        foreach ($section['fields'] ?? [] as $code) {
            $field = $byCode->get($code);
            if ($field) {
                $inner .= '<div>'.$renderField($field).'</div>';
            }
        }
        $heading = ! empty($section['label'])
            ? '<div style="font-weight:700;font-size:0.85rem;margin-bottom:0.75rem;">'.e($section['label']).'</div>'
            : '';

        return '<div style="border:1px solid rgba(107,114,128,0.25);border-radius:0.5rem;padding:1rem;margin-bottom:1rem;">'
            .$heading
            .'<div style="display:grid;grid-template-columns:repeat('.$cols.',1fr);gap:0 1rem;">'.$inner.'</div>'
            .'</div>';
    };
@endphp

<div style="max-width:42rem;">
    @if (empty($fields))
        <div style="color:rgb(107 114 128);font-size:0.85rem;">Add fields to see a preview.</div>
    @elseif (empty($steps))
        @foreach ($fields as $field)
            {!! $renderField($field) !!}
        @endforeach
    @else
        @php $multi = count($steps) > 1; @endphp

        @if ($multi)
            {{-- Wizard stepper header --}}
            <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
                @foreach ($steps as $step)
                    <div style="display:flex;align-items:center;gap:0.4rem;">
                        <span style="width:1.5rem;height:1.5rem;border-radius:999px;background:#0ea5e9;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:600;">{{ $loop->iteration }}</span>
                        <span style="font-size:0.8rem;font-weight:600;">{{ $step['label'] ?? ('Step '.$loop->iteration) }}</span>
                    </div>
                    @if (! $loop->last)
                        <span style="flex:1;min-width:1.5rem;height:1px;background:rgba(107,114,128,0.4);"></span>
                    @endif
                @endforeach
            </div>
        @endif

        @foreach ($steps as $step)
            <div @if ($multi) style="border:1px solid rgba(14,165,233,0.35);border-radius:0.5rem;padding:0.75rem 1rem;margin-bottom:1.25rem;" @endif>
                @if ($multi)
                    <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.05em;color:#0ea5e9;margin-bottom:0.75rem;">
                        Step {{ $loop->iteration }} &mdash; {{ $step['label'] ?? '' }}
                    </div>
                @endif
                @foreach ($step['sections'] ?? [] as $section)
                    {!! $renderSection($section) !!}
                @endforeach
            </div>
        @endforeach
    @endif
</div>
