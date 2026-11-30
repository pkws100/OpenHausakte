<?php

declare(strict_types=1);

use OpenHausakte\Core\ConnectEvidence;
use OpenHausakte\Core\Database;
use OpenHausakte\Core\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
require dirname(__DIR__, 2) . '/vendor/autoload.php';

if (Env::get('OHA_CONNECT_EVIDENCE_DIR') === null) {
    exit(0);
}
$healthy = false;
try {
    $healthy = (string) Database::connection(2)->query('SELECT 1')->fetchColumn() === '1';
} catch (Throwable) {
    // Only the technical status belongs in the marker.
}
ConnectEvidence::write('db', $healthy ? 'ok' : 'error');
exit($healthy ? 0 : 1);
