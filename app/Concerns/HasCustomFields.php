<?php

namespace App\Concerns;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasCustomFields
{
    public function customFieldValues(): MorphMany
    {
        return $this->morphMany(CustomFieldValue::class, 'customizable');
    }

    public function customField(string $code): mixed
    {
        $value = $this->customFieldValues()
            ->whereHas('customField', fn ($q) => $q
                ->where('code', $code)
                ->where('model_type', static::class))
            ->with('customField')
            ->first();

        return $value?->getTypedValue();
    }

    public function setCustomField(string $code, mixed $value): void
    {
        $field = CustomField::query()
            ->where('model_type', static::class)
            ->where('code', $code)
            ->whereIn('brand_id', array_filter([$this->brand_id ?? null, null], fn ($v) => $v !== false))
            ->firstOrFail();

        $cfv = CustomFieldValue::query()->firstOrNew([
            'custom_field_id' => $field->getKey(),
            'customizable_type' => static::class,
            'customizable_id' => $this->getKey(),
        ]);

        $cfv->setRelation('customField', $field);
        $cfv->setTypedValue($value);
        $cfv->save();
    }

    /** @return array<string, mixed> */
    public function getAllCustomFields(): array
    {
        return $this->customFieldValues()
            ->with('customField')
            ->get()
            ->mapWithKeys(fn (CustomFieldValue $v) => [
                $v->customField?->code => $v->getTypedValue(),
            ])
            ->filter(fn ($v, $k) => $k !== null)
            ->all();
    }
}
