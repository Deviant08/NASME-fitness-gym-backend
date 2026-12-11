<?php
/**
 * NASME GYM security hardening:
 * Public web installation is disabled. The former installer created predictable
 * admin/staff credentials, inserted demonstration member/payment data, and
 * returned database exception details. Apply reviewed schema migrations through
 * a trusted deployment/CLI process instead.
 */
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'error' => 'Web installation is disabled. Apply database migrations through a trusted deployment process.',
    'code' => 'WEB_INSTALLER_DISABLED'
]);
exit;
