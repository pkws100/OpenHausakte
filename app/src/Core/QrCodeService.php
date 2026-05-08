<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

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
        $baseUrl = $this->configuredBaseUrl() ?? $this->requestBaseUrl();

        return $baseUrl . '/' . ltrim($relativePath, '/');
    }

    private function configuredBaseUrl(): ?string
    {
        $value = Env::get('APP_URL');

        if ($value === null) {
            return null;
        }

        $baseUrl = $this->normalizeBaseUrl($value);

        if ($baseUrl === null) {
            throw new RuntimeException('APP_URL must be an absolute http:// or https:// URL.');
        }

        return $baseUrl;
    }

    private function requestBaseUrl(): string
    {
        $scheme = $this->forwardedScheme() ?? $this->requestScheme();
        $host = $this->forwardedHost() ?? $this->requestHost() ?? 'localhost';

        return $this->normalizeBaseUrl($scheme . '://' . $host) ?? 'http://localhost';
    }

    private function forwardedScheme(): ?string
    {
        $proto = $this->firstHeaderValue('HTTP_X_FORWARDED_PROTO');

        if ($proto === null) {
            return null;
        }

        $proto = strtolower($proto);

        return in_array($proto, ['http', 'https'], true) ? $proto : null;
    }

    private function requestScheme(): string
    {
        $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';

        return $https ? 'https' : 'http';
    }

    private function forwardedHost(): ?string
    {
        return $this->validHost($this->firstHeaderValue('HTTP_X_FORWARDED_HOST'));
    }

    private function requestHost(): ?string
    {
        return $this->validHost($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? null);
    }

    private function firstHeaderValue(string $name): ?string
    {
        $value = $_SERVER[$name] ?? null;

        if (!is_string($value) || $value === '') {
            return null;
        }

        $first = trim(explode(',', $value, 2)[0]);

        if ($first === '' || preg_match('/[\x00-\x1F\x7F]/', $first)) {
            return null;
        }

        return $first;
    }

    private function validHost(?string $host): ?string
    {
        if ($host === null) {
            return null;
        }

        $host = trim($host);

        if ($host === '' || preg_match('/[\x00-\x1F\x7F\s\/\\\\@?#]/', $host)) {
            return null;
        }

        if ($this->isBracketedIpv6Host($host) || $this->isIpv4OrDnsHost($host)) {
            return $host;
        }

        return null;
    }

    private function isBracketedIpv6Host(string $host): bool
    {
        if (!preg_match('/^\[([0-9a-fA-F:.]+)](?::([0-9]{1,5}))?$/', $host, $matches)) {
            return false;
        }

        if (!filter_var($matches[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return false;
        }

        return $this->validPort($matches[2] ?? null);
    }

    private function isIpv4OrDnsHost(string $host): bool
    {
        if (substr_count($host, ':') > 1) {
            return false;
        }

        $hostname = $host;
        $port = null;

        if (str_contains($host, ':')) {
            [$hostname, $port] = explode(':', $host, 2);
        }

        if (!$this->validPort($port)) {
            return false;
        }

        if ($hostname === 'localhost' || filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return true;
        }

        return (bool) preg_match(
            '/^(?=.{1,253}\.?$)([A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.?$/',
            $hostname
        );
    }

    private function validPort(?string $port): bool
    {
        if ($port === null || $port === '') {
            return true;
        }

        $value = filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);

        return $value !== false;
    }

    private function normalizeBaseUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        $parts = parse_url($url);

        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }

        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':' . (string) $parts['port'] : '';
        $path = (string) ($parts['path'] ?? '');

        if ($this->validHost($host . $port) === null || preg_match('/[\x00-\x1F\x7F\s]/', $path)) {
            return null;
        }

        return rtrim($scheme . '://' . $host . $port . $path, '/');
    }
}
