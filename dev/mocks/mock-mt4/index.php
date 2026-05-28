<?php

header('Content-Type: application/json');

http_response_code(501);

echo json_encode([
    'error' => [
        'code' => 'NOT_IMPLEMENTED',
        'message' => 'mock-mt4 — endpoints land per M7.3. See README.md.',
    ],
]);
