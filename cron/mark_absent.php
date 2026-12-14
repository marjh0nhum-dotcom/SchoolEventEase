<?php
// Run this script from the hosting scheduler (CLI), not from a public browser URL.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Forbidden\n"); }
require_once __DIR__ . '/../config/app.php';
$updated = mark_expired_registrations_absent();
echo "Registrations marked absent: {$updated}" . PHP_EOL;
