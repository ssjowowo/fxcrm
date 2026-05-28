<?php

namespace App\Concerns;

trait HasInlineAddress
{
    /** @return array<int, string> */
    public static function addressColumns(): array
    {
        return [
            'address_line_1',
            'address_line_2',
            'city',
            'state_or_region',
            'state_or_region_code',
            'postal_code',
            'country_code',
            'subdivision_code',
        ];
    }

    public static function bootHasInlineAddress(): void
    {
        static::updating(function ($model): void {
            $changed = collect(static::addressColumns())
                ->contains(fn (string $column) => $model->isDirty($column));

            if ($changed && $model->address_verification_status !== 'unverified') {
                $model->address_verification_status = 'unverified';
                $model->address_verified_at = null;
                $model->address_verified_by_user_id = null;
                $model->address_verified_via_document_id = null;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function address(): array
    {
        $values = [];
        foreach (static::addressColumns() as $column) {
            $values[$column] = $this->{$column};
        }

        return $values;
    }

    public function hasCompleteAddress(): bool
    {
        return ! empty($this->address_line_1)
            && ! empty($this->city)
            && ! empty($this->postal_code)
            && ! empty($this->country_code);
    }
}
