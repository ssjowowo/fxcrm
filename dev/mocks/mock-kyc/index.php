<?php

header('Content-Type: application/json');

http_response_code(501);

echo json_encode([
    'error' => [
        'code' => 'NOT_IMPLEMENTED',
        'message' => 'mock-kyc — endpoints land per M2.3. See README.md.',
    ],
]);
