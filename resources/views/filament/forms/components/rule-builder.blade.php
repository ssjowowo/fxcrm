@php
    $statePath = $getStatePath();
    $subjectClass = $getSubjectClass();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <livewire:rule-builder
        wire:model="{{ $statePath }}"
        :subject-class="$subjectClass"
        :key="'rule-builder-'.$statePath" />
</x-dynamic-component>
