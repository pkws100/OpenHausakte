<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$key = openssl_pkey_new([
    'private_key_type' => OPENSSL_KEYTYPE_EC,
    'curve_name' => 'prime256v1',
]);

if ($key === false) {
    fwrite(STDERR, "VAPID-Schluessel konnten nicht erzeugt werden.\n");
    exit(1);
}

$details = openssl_pkey_get_details($key);
$ec = is_array($details) ? ($details['ec'] ?? null) : null;
if (!is_array($ec) || !isset($ec['x'], $ec['y'], $ec['d'])) {
    fwrite(STDERR, "OpenSSL lieferte keine EC-Schluesseldaten.\n");
    exit(1);
}

$publicKey = base64UrlEncode("\x04" . str_pad((string) $ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad((string) $ec['y'], 32, "\0", STR_PAD_LEFT));
$privateKey = base64UrlEncode(str_pad((string) $ec['d'], 32, "\0", STR_PAD_LEFT));

echo "WEB_PUSH_VAPID_PUBLIC_KEY=" . $publicKey . PHP_EOL;
echo "WEB_PUSH_VAPID_PRIVATE_KEY=" . $privateKey . PHP_EOL;
echo PHP_EOL;
echo "Diese Werte einmalig in .env uebernehmen und WEB_PUSH_SUBJECT passend setzen." . PHP_EOL;

function base64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}
