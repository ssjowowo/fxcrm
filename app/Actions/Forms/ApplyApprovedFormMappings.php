<?php

namespace App\Actions\Forms;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Client;
use App\Models\FormSubmission;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Copies the answers of mapped form fields onto the Client when a submission is
 * approved. Native columns are written via fill(); custom fields via
 * setCustomField(); an address field spreads its sub-array onto the inline
 * address columns. Blank answers are skipped so an empty field never clobbers
 * existing Client data.
 */
class ApplyApprovedFormMappings
{
    /**
     * @var array<int, string>
     */
    private const ADDRESS_KEYS = [
        'address_line_1', 'address_line_2', 'city', 'state_or_region',
        'state_or_region_code', 'postal_code', 'country_code',
    ];

    public function __construct(
        private readonly RecordSystemEventAction $recordEvent,
    ) {
    }

    public function apply(FormSubmission $submission): void
    {
        $client = $submission->subject;
        if (! $client instanceof Client) {
            return;
        }

        $data = $submission->data_json ?? [];
        $fillable = $client->getFillable();

        $fill = [];
        $customWrites = [];
        $touched = [];

        foreach ($submission->form->fields() as $field) {
            $mapping = $field['mapping'] ?? '';
            if ($mapping === '' || $mapping === null) {
                continue;
            }

            $value = $data[$field['field_code']] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            if ($mapping === 'address' && ($field['type'] ?? null) === 'address' && is_array($value)) {
                foreach (self::ADDRESS_KEYS as $key) {
                    if (array_key_exists($key, $value) && $value[$key] !== null && $value[$key] !== '') {
                        $fill[$key] = $value[$key];
                        $touched[] = $key;
                    }
                }

                continue;
            }

            if (str_starts_with($mapping, 'col:')) {
                $column = substr($mapping, 4);
                if (in_array($column, $fillable, true)) {
                    $fill[$column] = $value;
                    $touched[] = $column;
                }

                continue;
            }

            if (str_starts_with($mapping, 'custom:')) {
                $customWrites[substr($mapping, 7)] = $value;
            }
        }

        if ($fill !== []) {
            $client->fill($fill)->save();
        }

        foreach ($customWrites as $code => $value) {
            try {
                $client->setCustomField($code, $value);
                $touched[] = "custom:{$code}";
            } catch (ModelNotFoundException) {
                // The custom field was removed after the form was built; skip it.
            }
        }

        if ($touched === []) {
            return;
        }

        $this->recordEvent->record(
            eventCode: 'client.profile_updated_from_form',
            subject: $client,
            context: [
                'form_id' => $submission->form_id,
                'form_submission_id' => $submission->getKey(),
                'fields' => array_values(array_unique($touched)),
            ],
        );
    }
}
