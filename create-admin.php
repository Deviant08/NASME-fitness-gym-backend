<?php
/**
 * NASME GYM security hardening:
 * This public account-reset endpoint has been permanently disabled.
 * Create the first administrator through a trusted, authenticated deployment
 * procedure; never expose a URL that resets known usernames/passwords.
 */
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'error' => 'This account setup endpoint is disabled.',
    'code' => 'SETUP_ENDPOINT_DISABLED'
]);
exit;
