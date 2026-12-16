<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Priyank\GeoIpRedirect\Model\Config\Source\ActionMode;
use Priyank\GeoIpRedirect\Model\Config\Source\ApplyLogic;
use Priyank\GeoIpRedirect\Model\Config\Source\DbProvider;
use Priyank\GeoIpRedirect\Model\Config\Source\DetectionSource;
use Priyank\GeoIpRedirect\Model\Config\Source\PopupStyle;

class Config
{
    public const COOKIE_DECIDED = 'priyank_geoip_decided';

    private ScopeConfigInterface $scopeConfig;
    private Json $json;
    private EncryptorInterface $encryptor;

    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Json $json,
        EncryptorInterface $encryptor
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->json = $json;
        $this->encryptor = $encryptor;
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/general/enabled', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getActionMode(?int $storeId = null): string
    {
        return (string)($this->scopeConfig->getValue('priyank_geoip/general/action_mode', ScopeInterface::SCOPE_STORE, $storeId) ?: ActionMode::MODE_POPUP);
    }

    public function isFirstVisitOnly(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/general/first_visit_only', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getCookieLifetimeDays(?int $storeId = null): int
    {
        $days = (int)$this->scopeConfig->getValue('priyank_geoip/general/cookie_lifetime_days', ScopeInterface::SCOPE_STORE, $storeId);
        return $days > 0 ? $days : 30;
    }

    public function isStoreRedirectEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/general/enable_store_redirect', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isUrlRedirectEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/general/enable_url_redirect', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isCurrencySwitchEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/general/enable_currency_switch', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getApplyLogic(?int $storeId = null): string
    {
        return (string)($this->scopeConfig->getValue('priyank_geoip/general/apply_logic', ScopeInterface::SCOPE_STORE, $storeId) ?: ApplyLogic::EXCEPT_EXCLUDED);
    }

    public function getStoreMapping(?int $websiteId = null): array
    {
        return $this->decodeMatrix(
            $this->scopeConfig->getValue('priyank_geoip/store_mapping/rules', ScopeInterface::SCOPE_WEBSITE, $websiteId)
        );
    }

    public function getUrlMapping(?int $storeId = null): array
    {
        return $this->decodeMatrix(
            $this->scopeConfig->getValue('priyank_geoip/url_mapping/rules', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getCurrencyMapping(?int $storeId = null): array
    {
        return $this->decodeMatrix(
            $this->scopeConfig->getValue('priyank_geoip/currency_mapping/rules', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getPopupStyle(?int $storeId = null): string
    {
        return (string)($this->scopeConfig->getValue('priyank_geoip/popup/style', ScopeInterface::SCOPE_STORE, $storeId) ?: PopupStyle::MODAL);
    }

    public function isShowPopupFlag(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/popup/show_flag', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getPopupTitle(?int $storeId = null): string
    {
        $val = (string)($this->scopeConfig->getValue('priyank_geoip/popup/title', ScopeInterface::SCOPE_STORE, $storeId) ?: 'Switch Store & Language?');
        return (string)__($val);
    }

    public function getPopupMessage(?int $storeId = null): string
    {
        $val = (string)($this->scopeConfig->getValue('priyank_geoip/popup/message', ScopeInterface::SCOPE_STORE, $storeId) ?: 'We noticed you are visiting from {country}. Would you like to switch to our {store} store?');
        return (string)__($val);
    }

    public function getPopupAcceptLabel(?int $storeId = null): string
    {
        $val = (string)($this->scopeConfig->getValue('priyank_geoip/popup/accept_label', ScopeInterface::SCOPE_STORE, $storeId) ?: 'Switch Store');
        return (string)__($val);
    }

    public function getPopupDeclineLabel(?int $storeId = null): string
    {
        $val = (string)($this->scopeConfig->getValue('priyank_geoip/popup/decline_label', ScopeInterface::SCOPE_STORE, $storeId) ?: 'Stay Here');
        return (string)__($val);
    }

    public function isIgnoreBots(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/restrictions/ignore_bots', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getIgnoredUserAgents(?int $storeId = null): array
    {
        return $this->splitLines(
            (string)$this->scopeConfig->getValue('priyank_geoip/restrictions/ignored_user_agents', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getExcludedUrls(?int $storeId = null): array
    {
        return $this->splitLines(
            (string)$this->scopeConfig->getValue('priyank_geoip/restrictions/excluded_urls', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getSpecifiedUrls(?int $storeId = null): array
    {
        return $this->splitLines(
            (string)$this->scopeConfig->getValue('priyank_geoip/restrictions/specified_urls', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getIgnoredIps(?int $storeId = null): array
    {
        return $this->splitLines(
            (string)$this->scopeConfig->getValue('priyank_geoip/restrictions/ignored_ips', ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getBlockedCountries(?int $storeId = null): array
    {
        $raw = (string)$this->scopeConfig->getValue('priyank_geoip/restrictions/blocked_countries', ScopeInterface::SCOPE_STORE, $storeId);
        if (trim($raw) === '') {
            return [];
        }
        return array_values(array_filter(array_map('strtoupper', array_map('trim', explode(',', $raw)))));
    }

    public function getBlockedRedirectUrl(?int $storeId = null): string
    {
        return trim((string)$this->scopeConfig->getValue('priyank_geoip/restrictions/blocked_redirect_url', ScopeInterface::SCOPE_STORE, $storeId));
    }

    public function getDetectionSource(): string
    {
        return (string)($this->scopeConfig->getValue('priyank_geoip/database/detection_source') ?: DetectionSource::AUTO);
    }

    public function getDbProvider(): string
    {
        return (string)($this->scopeConfig->getValue('priyank_geoip/database/db_provider') ?: DbProvider::DBIP_LITE);
    }

    public function getMaxMindLicenseKey(): string
    {
        $raw = (string)$this->scopeConfig->getValue('priyank_geoip/database/maxmind_license_key');
        if ($raw === '') {
            return '';
        }
        try {
            return trim($this->encryptor->decrypt($raw));
        } catch (\Throwable $e) {
            return trim($raw);
        }
    }

    public function isQueryTestAllowed(): bool
    {
        return $this->scopeConfig->isSetFlag('priyank_geoip/database/allow_query_test');
    }

    private function decodeMatrix($raw): array
    {
        if (is_array($raw)) {
            return array_values($raw);
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        try {
            $decoded = $this->json->unserialize($raw);
            return is_array($decoded) ? array_values($decoded) : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function splitLines(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }
        return $out;
    }
}
