<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguagesSeeder extends Seeder
{
    public const LANGUAGES = [
        ['code' => 'en', 'name' => 'English',    'native_name' => 'English',    'is_rtl' => false],
        ['code' => 'el', 'name' => 'Greek',      'native_name' => 'Ελληνικά',   'is_rtl' => false],
        ['code' => 'fr', 'name' => 'French',     'native_name' => 'Français',   'is_rtl' => false],
        ['code' => 'de', 'name' => 'German',     'native_name' => 'Deutsch',    'is_rtl' => false],
        ['code' => 'es', 'name' => 'Spanish',    'native_name' => 'Español',    'is_rtl' => false],
        ['code' => 'it', 'name' => 'Italian',    'native_name' => 'Italiano',   'is_rtl' => false],
        ['code' => 'pt', 'name' => 'Portuguese', 'native_name' => 'Português',  'is_rtl' => false],
        ['code' => 'ar', 'name' => 'Arabic',     'native_name' => 'العربية',     'is_rtl' => true],
    ];

    public function run(): void
    {
        foreach (self::LANGUAGES as $language) {
            Language::query()->updateOrCreate(
                ['code' => $language['code']],
                $language + ['is_active' => true],
            );
        }
    }
}
