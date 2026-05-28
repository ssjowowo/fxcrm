<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LanguagesSeeder::class,
            DefaultBrandSeeder::class,
            AddressValidationConfigurationSeeder::class,
            CountriesSeeder::class,
            ModelLayoutDefaultsSeeder::class,
            DocumentTypesSeeder::class,
            VerificationLevelsSeeder::class,
            FormsSeeder::class,
            OnboardingFlowsSeeder::class,
            SensitiveOperationsSeeder::class,
        ]);
    }
}
