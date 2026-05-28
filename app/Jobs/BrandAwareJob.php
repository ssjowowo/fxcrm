<?php

namespace App\Jobs;

use App\Models\Brand;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

abstract class BrandAwareJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ?int $brandId = null,
        public ?string $locale = null,
    ) {
    }

    public function handle(): void
    {
        $brand = $this->brandId ? Brand::find($this->brandId) : null;

        if ($brand) {
            Filament::setTenant($brand);
        }

        if ($this->locale) {
            app()->setLocale($this->locale);
        }

        $this->handleWithContext();
    }

    abstract protected function handleWithContext(): void;
}
