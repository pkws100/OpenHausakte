<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class QrCodeService
{
    public function svg(string $absoluteUrl): string
    {
        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
        ]);

        return (string) (new QRCode($options))->render($absoluteUrl);
    }

    public function absoluteUrl(string $relativePath): string
    {
        $baseUrl = rtrim((string) Env::get('APP_URL', ''), '/');

        if ($baseUrl === '') {
            $baseUrl = $this->requestBaseUrl();
        }

        return $baseUrl . '/' . ltrim($relativePath, '/');
    }

    private function requestBaseUrl(): string
    {
        $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        return $scheme . '://' . $host;
    }
}
