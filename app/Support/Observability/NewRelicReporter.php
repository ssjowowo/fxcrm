<?php

namespace App\Support\Observability;

class NewRelicReporter
{
    public static function configureTransaction(?string $brandId = null, ?string $subjectType = null, ?string $subjectId = null, ?string $queue = null): void
    {
        if (! extension_loaded('newrelic')) {
            return;
        }

        $role = (string) env('CONTAINER_ROLE', 'web');

        if (function_exists('newrelic_set_appname')) {
            \newrelic_set_appname("Forex CRM / {$role}");
        }

        if (function_exists('newrelic_add_custom_parameter')) {
            \newrelic_add_custom_parameter('container_role', $role);

            if ($brandId !== null) {
                \newrelic_add_custom_parameter('brand_id', $brandId);
            }
            if ($subjectType !== null) {
                \newrelic_add_custom_parameter('subject_type', $subjectType);
            }
            if ($subjectId !== null) {
                \newrelic_add_custom_parameter('subject_id', $subjectId);
            }
            if ($queue !== null) {
                \newrelic_add_custom_parameter('queue', $queue);
            }
        }
    }

    public static function nameTransaction(string $name): void
    {
        if (function_exists('newrelic_name_transaction')) {
            \newrelic_name_transaction($name);
        }
    }
}
