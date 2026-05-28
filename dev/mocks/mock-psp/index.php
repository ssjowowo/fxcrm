<?php

header('Content-Type: application/json');

http_response_code(501);

echo json_encode([
    'error' => [
        'code' => 'NOT_IMPLEMENTED',
        'message' => 'mock-psp — endpoints land per M3.2. See README.md.',
    ],
]);
