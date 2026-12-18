<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Priyank\GeoIpRedirect\Model\Config\Source\ActionMode;
use Priyank\GeoIpRedirect\Model\Config\Source\ApplyLogic;

class RedirectEvaluator
{
    private Config $config;
    private GeoIpResolver $resolver;
    private StoreManagerInterface $storeManager;
    private CookieManagerInterface $cookieManager;

    public function __construct(
        Config $config,
        GeoIpResolver $resolver,
        StoreManagerInterface $storeManager,
        CookieManagerInterface $cookieManager
    ) {
        $this->config = $config;
        $this->resolver = $resolver;
        $this->storeManager = $storeManager;
        $this->cookieManager = $cookieManager;
    }

    public function evaluate(
        HttpRequest $request,
        string $currentPath = '/',
        ?string $explicitIp = null,
        ?string $testCountry = null,
        bool $ignoreCookie = false
    ): array {
        $store = $this->storeManager->getStore();
        $storeId = (int)$store->getId();
        $websiteId = (int)$store->getWebsiteId();

        $baseResult = [
            'action' => 'none',
            'reason' => '',
            'country_code' => '',
            'country_name' => '',
            'source' => 'none',
            'ip' => '',
            'current_store_code' => (string)$store->getCode(),
            'current_currency' => (string)$store->getCurrentCurrencyCode(),
            'target_url' => '',
            'target_store_code' => '',
            'target_store_name' => '',
            'target_currency' => '',
            'popup' => null,
        ];

        if (!$this->config->isEnabled($storeId) && $explicitIp === null) {
            $baseResult['reason'] = 'disabled';
            return $baseResult;
        }

        // 1. Bot / Crawler SEO Protection
        if ($explicitIp === null && $testCountry === null && $this->config->isIgnoreBots($storeId)) {
            $ua = (string)$request->getServer('HTTP_USER_AGENT');
            if ($this->isBotUserAgent($ua, $this->config->getIgnoredUserAgents($storeId))) {
                $baseResult['reason'] = 'crawler_ignored';
                return $baseResult;
            }
        }

        // 2. First-visit decision cookie check
        if (
            !$ignoreCookie
            && $explicitIp === null
            && $testCountry === null
            && $this->config->isFirstVisitOnly($storeId)
            && $this->cookieManager->getCookie(Config::COOKIE_DECIDED)
        ) {
            $baseResult['reason'] = 'already_decided';
            return $baseResult;
        }

        // 3. Path Apply Logic (Excluded / Specified URLs)
        if ($explicitIp === null && !$this->isPathEligible($currentPath, $storeId)) {
            $baseResult['reason'] = 'url_excluded';
            return $baseResult;
        }

        // 4. Resolve IP & Country
        $geo = $this->resolver->resolve($request, $explicitIp, $testCountry);
        $baseResult['country_code'] = $geo['country_code'];
        $baseResult['country_name'] = $geo['country_name'];
        $baseResult['source'] = $geo['source'];
        $baseResult['ip'] = $geo['ip'];

        if ($this->resolver->isIpIgnored($geo['ip'], $this->config->getIgnoredIps($storeId)) && $testCountry === null) {
            $baseResult['reason'] = 'ip_whitelisted';
            return $baseResult;
        }

        $cc = $geo['country_code'];
        if ($cc === '') {
            $baseResult['reason'] = 'country_unresolved';
            return $baseResult;
        }

        // 5. Restricted / Blocked Countries (Always enforced immediately)
        $blockedCountries = $this->config->getBlockedCountries($storeId);
        if (in_array($cc, $blockedCountries, true)) {
            $blockedUrl = $this->config->getBlockedRedirectUrl($storeId);
            if ($blockedUrl !== '') {
                $baseResult['action'] = 'redirect';
                $baseResult['reason'] = 'country_restricted';
                $baseResult['target_url'] = $blockedUrl;
                return $baseResult;
            }
        }

        // 6. Country -> Custom URL Redirect (Highest Priority)
        if ($this->config->isUrlRedirectEnabled($storeId)) {
            $matchedUrl = $this->findMatchedValue($cc, $this->config->getUrlMapping($storeId), 'target_url');
            if ($matchedUrl !== '' && preg_match('#^https?://#i', $matchedUrl)) {
                $baseResult['target_url'] = $matchedUrl;
                $baseResult['reason'] = 'url_rule_matched';
                return $this->finalizeAction($baseResult, $storeId);
            }
        }

        // 7. Determine Target Currency (if enabled)
        $targetCurrency = '';
        if ($this->config->isCurrencySwitchEnabled($storeId)) {
            $matchedCurrency = strtoupper($this->findMatchedValue($cc, $this->config->getCurrencyMapping($storeId), 'currency'));
            if ($matchedCurrency !== '' && $matchedCurrency !== strtoupper((string)$store->getCurrentCurrencyCode())) {
                $allowed = $store->getAvailableCurrencyCodes(true);
                if (in_array($matchedCurrency, $allowed, true)) {
                    $targetCurrency = $matchedCurrency;
                    $baseResult['target_currency'] = $targetCurrency;
                }
            }
        }

        // 8. Country -> Store View Mapping
        if ($this->config->isStoreRedirectEnabled($storeId)) {
            $targetStoreIdStr = $this->findMatchedValue($cc, $this->config->getStoreMapping($websiteId), 'store_id');
            if ($targetStoreIdStr !== '') {
                $targetStoreId = (int)$targetStoreIdStr;
                if ($targetStoreId > 0 && $targetStoreId !== $storeId) {
                    try {
                        $targetStore = $this->storeManager->getStore($targetStoreId);
                        if ((bool)$targetStore->getIsActive()) {
                            $targetUrl = $this->buildEquivalentStoreUrl($store, $targetStore, $currentPath, $targetCurrency);
                            $baseResult['target_url'] = $targetUrl;
                            $baseResult['target_store_code'] = (string)$targetStore->getCode();
                            $baseResult['target_store_name'] = (string)$targetStore->getName();
                            $baseResult['reason'] = 'store_rule_matched';
                            return $this->finalizeAction($baseResult, $storeId);
                        }
                    } catch (\Throwable $e) {
                        // Ignore invalid/deleted store ID
                    }
                }
            }
        }

        // 9. Currency-only switch on current store
        if ($targetCurrency !== '') {
            $baseResult['target_url'] = $this->buildCurrencySwitchUrl($store, $currentPath, $targetCurrency);
            $baseResult['target_store_code'] = (string)$store->getCode();
            $baseResult['target_store_name'] = (string)$store->getName();
            $baseResult['reason'] = 'currency_rule_matched';
            return $this->finalizeAction($baseResult, $storeId);
        }

        $baseResult['reason'] = 'already_optimal';
        return $baseResult;
    }

    private function finalizeAction(array $result, int $storeId): array
    {
        $mode = $this->config->getActionMode($storeId);
        if ($mode === ActionMode::MODE_REDIRECT) {
            $result['action'] = 'redirect';
            return $result;
        }

        $result['action'] = 'popup';
        $targetLabel = $this->resolveLocalizedLanguageLabel(
            $result['target_store_code'],
            $result['target_store_name'] ?: $result['current_store_code']
        );
        $replacements = [
            '{country}' => $result['country_name'] ?: $result['country_code'],
            '{store}' => $targetLabel,
            '{currency}' => $result['target_currency'] ?: $result['current_currency'],
        ];
        $result['popup'] = [
            'style' => $this->config->getPopupStyle($storeId),
            'show_flag' => $this->config->isShowPopupFlag($storeId),
            'country_code' => $result['country_code'],
            'country_name' => $result['country_name'] ?: $result['country_code'],
            'target_flag_code' => $this->resolveStoreFlagCode($result['target_store_code'], $result['country_code']),
            'title' => strtr($this->config->getPopupTitle($storeId), $replacements),
            'message' => strtr($this->config->getPopupMessage($storeId), $replacements),
            'accept_label' => strtr($this->config->getPopupAcceptLabel($storeId), $replacements),
            'decline_label' => strtr($this->config->getPopupDeclineLabel($storeId), $replacements),
        ];
        return $result;
    }

    private function resolveLocalizedLanguageLabel(string $storeCode, string $fallbackName): string
    {
        $code = strtolower(trim($storeCode));
        $prefix = explode('_', $code)[0];
        $canonical = [
            'en' => 'English',
            'uk' => 'English',
            'us' => 'English',
            'de' => 'German',
            'at' => 'German',
            'ch' => 'German',
            'it' => 'Italian',
            'fr' => 'French',
            'es' => 'Spanish',
            'nl' => 'Dutch',
            'pl' => 'Polish',
            'pt' => 'Portuguese',
        ];
        $base = $canonical[$code] ?? $canonical[$prefix] ?? $fallbackName;
        return (string)__($base);
    }

    private function resolveStoreFlagCode(string $storeCode, string $fallbackCountryCode): string
    {
        $code = strtolower(trim($storeCode));
        $map = [
            'en' => 'GB',
            'uk' => 'GB',
            'us' => 'US',
            'de' => 'DE',
            'it' => 'IT',
            'fr' => 'FR',
            'es' => 'ES',
            'nl' => 'NL',
            'pl' => 'PL',
            'pt' => 'PT',
            'at' => 'AT',
            'ch' => 'CH',
            'se' => 'SE',
            'no' => 'NO',
            'dk' => 'DK',
            'fi' => 'FI',
            'cz' => 'CZ',
            'ro' => 'RO',
            'hu' => 'HU',
            'gr' => 'GR',
            'jp' => 'JP',
        ];
        if (isset($map[$code])) {
            return $map[$code];
        }
        $prefix = explode('_', $code)[0];
        if (isset($map[$prefix])) {
            return $map[$prefix];
        }
        return strtoupper($fallbackCountryCode);
    }

    private function stripInternalQueryParams(string $path): string
    {
        $parts = explode('?', $path, 2);
        if (count($parts) < 2) {
            return $path;
        }
        parse_str($parts[1], $query);
        unset($query['priyank_geoip_test'], $query['priyank_geoip_currency']);
        $qs = http_build_query($query);
        return $qs !== '' ? ($parts[0] . '?' . $qs) : $parts[0];
    }

    private function buildEquivalentStoreUrl($currentStore, $targetStore, string $currentPath, string $targetCurrency): string
    {
        $cleanPath = ltrim($this->stripInternalQueryParams($currentPath), '/');
        $curCode = (string)$currentStore->getCode();
        if ($curCode !== '' && str_starts_with($cleanPath, $curCode . '/')) {
            $cleanPath = substr($cleanPath, strlen($curCode) + 1);
        } elseif ($cleanPath === $curCode || str_starts_with($cleanPath, $curCode . '?')) {
            $cleanPath = substr($cleanPath, strlen($curCode));
        }

        $targetBase = rtrim((string)$targetStore->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/');
        if ($cleanPath !== '' && str_starts_with($cleanPath, '?')) {
            $url = $targetBase . '/' . $cleanPath;
        } else {
            $url = $cleanPath !== '' ? ($targetBase . '/' . ltrim($cleanPath, '/')) : ($targetBase . '/');
        }

        if ($targetCurrency !== '') {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . 'priyank_geoip_currency=' . rawurlencode($targetCurrency);
        }

        return $url;
    }

    private function buildCurrencySwitchUrl($store, string $currentPath, string $currencyCode): string
    {
        $base = rtrim((string)$store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/');
        $cleanPath = ltrim($this->stripInternalQueryParams($currentPath), '/');
        $curCode = (string)$store->getCode();
        if ($curCode !== '' && str_starts_with($cleanPath, $curCode . '/')) {
            $cleanPath = substr($cleanPath, strlen($curCode) + 1);
        } elseif ($cleanPath === $curCode || str_starts_with($cleanPath, $curCode . '?')) {
            $cleanPath = substr($cleanPath, strlen($curCode));
        }
        if ($cleanPath !== '' && str_starts_with($cleanPath, '?')) {
            $target = $base . '/' . $cleanPath;
        } else {
            $target = $cleanPath !== '' ? ($base . '/' . $cleanPath) : ($base . '/');
        }
        $sep = str_contains($target, '?') ? '&' : '?';
        return $target . $sep . 'priyank_geoip_currency=' . rawurlencode($currencyCode);
    }

    private function findMatchedValue(string $countryCode, array $rules, string $valueKey): string
    {
        foreach ($rules as $rule) {
            if (!is_array($rule) || empty($rule['countries']) || !isset($rule[$valueKey])) {
                continue;
            }
            $codes = array_map('strtoupper', array_map('trim', explode(',', (string)$rule['countries'])));
            if (in_array($countryCode, $codes, true) || in_array('*', $codes, true)) {
                return trim((string)$rule[$valueKey]);
            }
        }
        return '';
    }

    public function isBotUserAgent(string $userAgent, array $botPatterns): bool
    {
        if (trim($userAgent) === '') {
            return false;
        }
        foreach ($botPatterns as $pattern) {
            if ($pattern !== '' && stripos($userAgent, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }

    public function isPathEligible(string $currentPath, int $storeId): bool
    {
        $logic = $this->config->getApplyLogic($storeId);
        if ($logic === ApplyLogic::ALL_URLS) {
            return true;
        }

        $pathOnly = explode('?', $currentPath, 2)[0];
        $normalized = '/' . ltrim($pathOnly, '/');
        if ($logic === ApplyLogic::SPECIFIED_ONLY) {
            foreach ($this->config->getSpecifiedUrls($storeId) as $allowed) {
                if ($allowed === '/' && ($normalized === '/' || preg_match('#^/[a-z]{2}/?$#', $normalized))) {
                    return true;
                }
                if ($allowed !== '/' && stripos($normalized, $allowed) !== false) {
                    return true;
                }
            }
            return false;
        }

        // Default: except_excluded
        foreach ($this->config->getExcludedUrls($storeId) as $excluded) {
            if ($excluded !== '' && stripos($normalized, $excluded) !== false) {
                return false;
            }
        }
        return true;
    }
}
