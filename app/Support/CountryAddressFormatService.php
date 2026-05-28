<?php

namespace App\Support;

class CountryAddressFormatService
{
    /**
     * Per-country field configuration. Each entry is an ordered list of address
     * field codes describing the preferred display order, plus per-country
     * labels and required-ness flags.
     *
     * Format: ['fields' => [['code' => '...', 'label' => '...', 'required' => bool], ...]]
     *
     * Falls back to the `default` profile for any country not explicitly mapped.
     */
    public const PROFILES = [
        'default' => [
            'fields' => [
                ['code' => 'address_line_1',  'label' => 'Address line 1',  'required' => true],
                ['code' => 'address_line_2',  'label' => 'Address line 2',  'required' => false],
                ['code' => 'city',            'label' => 'City',            'required' => true],
                ['code' => 'state_or_region', 'label' => 'State / region',  'required' => false],
                ['code' => 'postal_code',     'label' => 'Postal code',     'required' => true],
            ],
        ],
        'US' => [
            'fields' => [
                ['code' => 'address_line_1',       'label' => 'Street address', 'required' => true],
                ['code' => 'address_line_2',       'label' => 'Apt / suite',    'required' => false],
                ['code' => 'city',                 'label' => 'City',           'required' => true],
                ['code' => 'state_or_region_code', 'label' => 'State',          'required' => true],
                ['code' => 'postal_code',          'label' => 'ZIP code',       'required' => true],
            ],
        ],
        'CA' => [
            'fields' => [
                ['code' => 'address_line_1',       'label' => 'Street address', 'required' => true],
                ['code' => 'address_line_2',       'label' => 'Unit / suite',   'required' => false],
                ['code' => 'city',                 'label' => 'City',           'required' => true],
                ['code' => 'state_or_region_code', 'label' => 'Province',       'required' => true],
                ['code' => 'postal_code',          'label' => 'Postal code',    'required' => true],
            ],
        ],
        'GB' => [
            'fields' => [
                ['code' => 'address_line_1',  'label' => 'Address line 1',  'required' => true],
                ['code' => 'address_line_2',  'label' => 'Address line 2',  'required' => false],
                ['code' => 'city',            'label' => 'Town / city',     'required' => true],
                ['code' => 'state_or_region', 'label' => 'County',          'required' => false],
                ['code' => 'postal_code',     'label' => 'Postcode',        'required' => true],
            ],
        ],
        'JP' => [
            'fields' => [
                ['code' => 'postal_code',     'label' => 'Postal code',     'required' => true],
                ['code' => 'state_or_region', 'label' => 'Prefecture',      'required' => true],
                ['code' => 'city',            'label' => 'City',            'required' => true],
                ['code' => 'address_line_1',  'label' => 'Block / street',  'required' => true],
                ['code' => 'address_line_2',  'label' => 'Building / unit', 'required' => false],
            ],
        ],
        'DE' => [
            'fields' => [
                ['code' => 'address_line_1',  'label' => 'Strasse + Nr.',   'required' => true],
                ['code' => 'address_line_2',  'label' => 'Zusatz',          'required' => false],
                ['code' => 'postal_code',     'label' => 'PLZ',             'required' => true],
                ['code' => 'city',            'label' => 'Stadt',           'required' => true],
                ['code' => 'state_or_region', 'label' => 'Bundesland',      'required' => false],
            ],
        ],
    ];

    /**
     * @return array{fields: array<int, array{code: string, label: string, required: bool}>}
     */
    public static function formatFor(?string $countryCode): array
    {
        if ($countryCode === null) {
            return self::PROFILES['default'];
        }

        return self::PROFILES[strtoupper($countryCode)] ?? self::PROFILES['default'];
    }

    public static function isFieldRequired(?string $countryCode, string $fieldCode): bool
    {
        $profile = self::formatFor($countryCode);

        foreach ($profile['fields'] as $field) {
            if ($field['code'] === $fieldCode) {
                return $field['required'];
            }
        }

        return false;
    }
}
