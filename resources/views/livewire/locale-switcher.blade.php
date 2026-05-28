<?php

use App\Models\Client;
use App\Models\Language;
use Livewire\Component;

new class extends Component
{
    public function switch(string $code): void
    {
        $user = auth('portal')->user();

        if (! $user instanceof Client) {
            return;
        }

        $active = Language::query()
            ->where('is_active', true)
            ->where('code', $code)
            ->exists();

        if (! $active) {
            return;
        }

        $user->update(['locale' => $code]);
        app()->setLocale($code);
        cookie()->queue(\App\Http\Middleware\DetectLocale::COOKIE_NAME, $code, 60 * 24 * 365);

        $this->redirect(request()->header('Referer') ?? '/portal');
    }

    public function with(): array
    {
        return [
            'languages' => Language::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'current' => app()->getLocale(),
        ];
    }
};
?>

<div style="display: inline-block; margin-right: 0.75rem;">
    <details class="fxcrm-locale-switcher" style="position: relative;">
        <summary style="cursor: pointer; padding: 0.25rem 0.5rem; border-radius: 0.375rem; list-style: none;">
            {{ strtoupper($current ?? 'EN') }}
        </summary>
        <div style="position: absolute; right: 0; margin-top: 0.25rem; background: white; border: 1px solid rgba(107,114,128,0.25); border-radius: 0.375rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); min-width: 160px; z-index: 50;"
             class="dark:!bg-gray-800 dark:!border-gray-700">
            @foreach ($languages as $language)
                <button type="button"
                        wire:click="switch('{{ $language->code }}')"
                        style="display: block; width: 100%; text-align: left; padding: 0.5rem 0.75rem; background: transparent; border: 0; cursor: pointer; {{ $language->code === $current ? 'font-weight: 600;' : '' }}">
                    {{ $language->native_name }}
                    <span style="color: rgb(107 114 128); font-size: 0.75rem; margin-left: 0.25rem;">({{ strtoupper($language->code) }})</span>
                </button>
            @endforeach
        </div>
    </details>
</div>
