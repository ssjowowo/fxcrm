<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Language;
use Database\Seeders\LanguagesSeeder;
use Livewire\Livewire;
use Tests\TestCase;

class LocaleSwitcherTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguagesSeeder::class);
    }

    public function test_switch_updates_client_locale_when_language_is_active(): void
    {
        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'L',
            'last_name' => 'S',
            'email' => 'ls@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        auth('portal')->login($client);

        Livewire::test('locale-switcher')->call('switch', 'el');

        $this->assertSame('el', $client->fresh()->locale);
    }

    public function test_switch_ignores_inactive_language(): void
    {
        Language::query()->where('code', 'el')->update(['is_active' => false]);

        $client = Client::create([
            'brand_id' => $this->brand->getKey(),
            'first_name' => 'L',
            'last_name' => 'S',
            'email' => 'ls2@test.test',
            'password' => bcrypt('x'),
            'locale' => 'en',
        ]);

        auth('portal')->login($client);

        Livewire::test('locale-switcher')->call('switch', 'el');

        $this->assertSame('en', $client->fresh()->locale);
    }
}
