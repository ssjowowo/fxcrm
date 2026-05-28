<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Strict attribute resolution
    |--------------------------------------------------------------------------
    | When true, the engine throws on unknown / incompatible attributes.
    | When false, missing attributes resolve to null and rules typically
    | evaluate to false safely.
    |
    | Default: enabled in local/testing via APP_ENV check; override anywhere
    | with RULE_ENGINE_STRICT=true|false.
    */
    'strict_attribute_resolution' => env(
        'RULE_ENGINE_STRICT',
        in_array(env('APP_ENV', 'production'), ['local', 'testing'], true),
    ),

    /*
    |--------------------------------------------------------------------------
    | Expression depth + breadth limits
    |--------------------------------------------------------------------------
    */
    'max_expression_depth' => 8,
    'max_leaves_per_rule' => 50,
];
