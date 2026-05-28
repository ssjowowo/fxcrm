<?php

namespace Tests\Feature\Portal;

use App\Filament\Portal\Auth\Register;
use App\Models\Client;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PortalRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('portal'));
        $this->brand->update(['is_active' => true]);
    }

    public function test_register_page_renders(): void
    {
        Livewire::test(Register::class)
            ->assertSuccessful()
            ->assertFormFieldExists('brand_id')
            ->assertFormFieldExists('first_name')
            ->assertFormFieldExists('email');
    }

    public function test_a_visitor_can_sign_up_and_is_scoped_to_the_chosen_brand(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'brand_id' => $this->brand->getKey(),
                'first_name' => 'New',
                'last_name' => 'Client',
                'email' => 'newbie@test.test',
                'password' => 'Sup3r-Secret-Pw',
                'passwordConfirmation' => 'Sup3r-Secret-Pw',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $client = Client::query()
            ->where('email', 'newbie@test.test')
            ->where('brand_id', $this->brand->getKey())
            ->first();

        $this->assertNotNull($client);
        $this->assertSame('en', $client->locale);
        $this->assertTrue(Hash::check('Sup3r-Secret-Pw', $client->password));
        $this->assertFalse((bool) $client->has_completed_onboarding, 'new sign-ups should still need onboarding');
    }

    public function test_email_must_be_unique_within_the_brand(): void
    {
        Client::factory()->create(['brand_id' => $this->brand->getKey(), 'email' => 'taken@test.test']);

        Livewire::test(Register::class)
            ->fillForm([
                'brand_id' => $this->brand->getKey(),
                'first_name' => 'Dup',
                'last_name' => 'Licate',
                'email' => 'taken@test.test',
                'password' => 'Sup3r-Secret-Pw',
                'passwordConfirmation' => 'Sup3r-Secret-Pw',
            ])
            ->call('register')
            ->assertHasFormErrors(['email']);
    }
}
