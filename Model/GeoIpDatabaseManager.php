<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model;

use GeoIp2\Database\Reader;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Io\File as IoFile;
use Priyank\GeoIpRedirect\Model\Config\Source\DbProvider;
use Psr\Log\LoggerInterface;

class GeoIpDatabaseManager
{
    public const DB_DIR = 'priyank_geoip';
    public const DB_FILENAME = 'GeoLite2-Country.mmdb';

    private DirectoryList $directoryList;
    private IoFile $ioFile;
    private Config $config;
    private LoggerInterface $logger;

    public function __construct(
        DirectoryList $directoryList,
        IoFile $ioFile,
        Config $config,
        LoggerInterface $logger
    ) {
        $this->directoryList = $directoryList;
        $this->ioFile = $ioFile;
        $this->config = $config;
        $this->logger = $logger;
    }

    public function getDatabasePath(): string
    {
        return rtrim($this->directoryList->getPath(DirectoryList::VAR_DIR), '/')
            . '/' . self::DB_DIR . '/' . self::DB_FILENAME;
    }

    public function getStatus(): array
    {
        $path = $this->getDatabasePath();
        if (!is_file($path) || !is_readable($path)) {
            return [
                'exists' => false,
                'path' => $path,
                'size_mb' => 0.0,
                'updated_at' => null,
            ];
        }

        return [
            'exists' => true,
            'path' => $path,
            'size_mb' => round((float)filesize($path) / (1024 * 1024), 2),
            'updated_at' => gmdate('Y-m-d H:i:s \U\T\C', (int)filemtime($path)),
        ];
    }

    public function downloadAndImport(?string $overrideProvider = null): array
    {
        $provider = $overrideProvider ?: $this->config->getDbProvider();
        $targetPath = $this->getDatabasePath();
        $targetDir = dirname($targetPath);
        $this->ioFile->checkAndCreateFolder($targetDir, 0775);

        $tmpMmdb = $targetDir . '/tmp_' . uniqid('geoip_', true) . '.mmdb';

        try {
            if ($provider === DbProvider::MAXMIND) {
                $this->downloadMaxMind($tmpMmdb);
            } else {
                $this->downloadDbIpLite($tmpMmdb);
            }

            // Validate MMDB readability before atomic swap
            $reader = new Reader($tmpMmdb);
            $testRecord = $reader->country('8.8.8.8');
            $testIso = (string)($testRecord->country->isoCode ?? '');
            $reader->close();

            if ($testIso === '') {
                throw new \RuntimeException('Downloaded GeoIP database failed validation lookup.');
            }

            if (!@rename($tmpMmdb, $targetPath)) {
                throw new \RuntimeException('Failed to move validated MMDB file into place.');
            }
            @chmod($targetPath, 0664);

            $status = $this->getStatus();
            $status['provider'] = $provider;
            $status['test_lookup'] = '8.8.8.8 -> ' . $testIso;
            return $status;
        } catch (\Throwable $e) {
            if (is_file($tmpMmdb)) {
                @unlink($tmpMmdb);
            }
            $this->logger->error('Priyank_GeoIpRedirect DB download failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function downloadDbIpLite(string $destMmdb): void
    {
        $yearMonth = gmdate('Y-m');
        $prevMonth = gmdate('Y-m', strtotime('-1 month'));
        $urls = [
            "https://download.db-ip.com/free/dbip-country-lite-{$yearMonth}.mmdb.gz",
            "https://download.db-ip.com/free/dbip-country-lite-{$prevMonth}.mmdb.gz",
        ];

        $gzData = null;
        $lastErr = '';
        foreach ($urls as $url) {
            try {
                $gzData = $this->httpGet($url);
                if (strlen($gzData) > 100000) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastErr = $e->getMessage();
            }
        }

        if ($gzData === null || strlen($gzData) < 100000) {
            throw new \RuntimeException('Could not download DB-IP Country Lite database: ' . $lastErr);
        }

        $decoded = @gzdecode($gzData);
        if ($decoded === false || strlen($decoded) < 100000) {
            throw new \RuntimeException('Failed to decompress DB-IP Country Lite gzip archive.');
        }

        if (file_put_contents($destMmdb, $decoded) === false) {
            throw new \RuntimeException('Unable to write temporary MMDB file.');
        }
    }

    private function downloadMaxMind(string $destMmdb): void
    {
        $key = $this->config->getMaxMindLicenseKey();
        if ($key === '') {
            throw new \RuntimeException('MaxMind license key is empty. Configure it or switch provider to DB-IP Country Lite.');
        }

        $url = 'https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-Country&license_key='
            . rawurlencode($key) . '&suffix=tar.gz';
        $tarGzData = $this->httpGet($url);
        if (strlen($tarGzData) < 100000) {
            throw new \RuntimeException('MaxMind download returned unexpected payload. Verify license key.');
        }

        $tmpDir = dirname($destMmdb);
        $tmpTarGz = $tmpDir . '/tmp_' . uniqid('mm_', true) . '.tar.gz';
        $tmpTar = substr($tmpTarGz, 0, -3);
        file_put_contents($tmpTarGz, $tarGzData);

        try {
            $pharGz = new \PharData($tmpTarGz);
            $pharGz->decompress();
            $phar = new \PharData($tmpTar);
            $found = false;
            foreach (new \RecursiveIteratorIterator($phar) as $file) {
                if (str_ends_with($file->getFilename(), '.mmdb')) {
                    file_put_contents($destMmdb, file_get_contents($file->getPathname()));
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new \RuntimeException('No .mmdb file found inside MaxMind tar.gz archive.');
            }
        } finally {
            if (is_file($tmpTarGz)) {
                @unlink($tmpTarGz);
            }
            if (is_file($tmpTar)) {
                @unlink($tmpTar);
            }
        }
    }

    private function httpGet(string $url): string
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('cURL initialization failed.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Priyank-GeoIpRedirect/1.0',
        ]);
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException("HTTP {$httpCode} while downloading GeoIP DB ({$err}).");
        }
        return (string)$body;
    }
}
