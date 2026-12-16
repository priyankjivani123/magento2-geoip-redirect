<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model;

use GeoIp2\Database\Reader;
use Magento\Directory\Model\CountryFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Priyank\GeoIpRedirect\Model\Config\Source\DetectionSource;
use Psr\Log\LoggerInterface;

class GeoIpResolver
{
    private Config $config;
    private GeoIpDatabaseManager $dbManager;
    private CountryFactory $countryFactory;
    private LoggerInterface $logger;
    private ?Reader $reader = null;

    public function __construct(
        Config $config,
        GeoIpDatabaseManager $dbManager,
        CountryFactory $countryFactory,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->dbManager = $dbManager;
        $this->countryFactory = $countryFactory;
        $this->logger = $logger;
    }

    public function getClientIp(HttpRequest $request): string
    {
        $candidates = [
            $request->getServer('HTTP_CF_CONNECTING_IP'),
            $request->getServer('HTTP_X_FORWARDED_FOR'),
            $request->getServer('HTTP_X_REAL_IP'),
            $request->getServer('REMOTE_ADDR'),
        ];

        foreach ($candidates as $raw) {
            if (!is_string($raw) || trim($raw) === '') {
                continue;
            }
            $parts = array_map('trim', explode(',', $raw));
            foreach ($parts as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
            if (filter_var($parts[0], FILTER_VALIDATE_IP)) {
                return $parts[0];
            }
        }

        return (string)$request->getClientIp(false);
    }

    /**
     * Resolve country code & source for a live request or explicit IP.
     *
     * @return array{country_code: string, country_name: string, ip: string, source: string}
     */
    public function resolve(HttpRequest $request, ?string $explicitIp = null, ?string $testCountry = null): array
    {
        $ip = $explicitIp ?: $this->getClientIp($request);

        // Optional QA test override (?priyank_geoip_test=IT)
        if ($testCountry !== null && $this->config->isQueryTestAllowed()) {
            $cc = strtoupper(trim($testCountry));
            if (preg_match('/^[A-Z]{2}$/', $cc)) {
                return [
                    'country_code' => $cc,
                    'country_name' => $this->getCountryName($cc),
                    'ip' => $ip,
                    'source' => 'query_test',
                ];
            }
        }

        $mode = $this->config->getDetectionSource();
        $code = '';
        $source = 'none';

        // 1. Cloudflare / Reverse-Proxy Header (only for live visitor, not explicit Admin test IP)
        if ($explicitIp === null && ($mode === DetectionSource::AUTO || $mode === DetectionSource::HEADER_ONLY)) {
            $headerCode = $this->detectFromHeaders($request);
            if ($headerCode !== '') {
                $code = $headerCode;
                $source = 'header';
            }
        }

        // 2. Local MMDB Database
        if ($code === '' && ($mode === DetectionSource::AUTO || $mode === DetectionSource::MMDB_ONLY || $explicitIp !== null)) {
            $mmdbCode = $this->detectFromMmdb($ip);
            if ($mmdbCode !== '') {
                $code = $mmdbCode;
                $source = 'mmdb';
            }
        }

        return [
            'country_code' => $code,
            'country_name' => $code !== '' ? $this->getCountryName($code) : '',
            'ip' => $ip,
            'source' => $source,
        ];
    }

    public function detectFromHeaders(HttpRequest $request): string
    {
        foreach (['HTTP_CF_IPCOUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE'] as $header) {
            $val = strtoupper(trim((string)$request->getServer($header)));
            if (preg_match('/^[A-Z]{2}$/', $val) && !in_array($val, ['XX', 'T1'], true)) {
                return $val;
            }
        }
        return '';
    }

    public function detectFromMmdb(string $ip): string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return '';
        }

        $path = $this->dbManager->getDatabasePath();
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }

        try {
            if ($this->reader === null) {
                $this->reader = new Reader($path);
            }
            $record = $this->reader->country($ip);
            $iso = strtoupper((string)($record->country->isoCode ?? ''));
            return preg_match('/^[A-Z]{2}$/', $iso) ? $iso : '';
        } catch (\Throwable $e) {
            $this->logger->debug('Priyank_GeoIpRedirect MMDB lookup miss for ' . $ip . ': ' . $e->getMessage());
            return '';
        }
    }

    public function getCountryName(string $countryCode): string
    {
        try {
            $country = $this->countryFactory->create()->loadByCode($countryCode);
            $name = (string)$country->getName();
            return $name !== '' ? $name : $countryCode;
        } catch (\Throwable $e) {
            return $countryCode;
        }
    }

    public function isIpIgnored(string $ip, array $ignoredRules): bool
    {
        if ($ip === '' || empty($ignoredRules)) {
            return false;
        }
        foreach ($ignoredRules as $rule) {
            $rule = trim($rule);
            if ($rule === '') {
                continue;
            }
            if ($rule === $ip) {
                return true;
            }
            if (str_contains($rule, '/') && $this->ipInCidr($ip, $rule)) {
                return true;
            }
        }
        return false;
    }

    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bitsStr] = explode('/', $cidr, 2);
        $bits = (int)$bitsStr;
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        if ($bits < 0 || $bits > 32) {
            return false;
        }
        $ipLong = ip2long($ip);
        $subLong = ip2long($subnet);
        $mask = $bits === 0 ? 0 : (~0 << (32 - $bits));
        return ($ipLong & $mask) === ($subLong & $mask);
    }
}
