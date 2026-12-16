<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\ViewModel;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Priyank\GeoIpRedirect\Model\Config;

class GeoIpConfig implements ArgumentInterface
{
    private Config $config;
    private StoreManagerInterface $storeManager;
    private UrlInterface $urlBuilder;

    public function __construct(
        Config $config,
        StoreManagerInterface $storeManager,
        UrlInterface $urlBuilder
    ) {
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->urlBuilder = $urlBuilder;
    }

    public function isEnabled(): bool
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        return $this->config->isEnabled($storeId);
    }

    public function getClientConfig(): array
    {
        $store = $this->storeManager->getStore();
        $storeId = (int)$store->getId();

        return [
            'resolveUrl' => $this->urlBuilder->getUrl('priyank_geoip/resolve/index'),
            'currencyUrl' => $this->urlBuilder->getUrl('priyank_geoip/resolve/currency'),
            'cookieName' => Config::COOKIE_DECIDED,
            'cookieDays' => $this->config->getCookieLifetimeDays($storeId),
            'firstVisitOnly' => $this->config->isFirstVisitOnly($storeId),
            'allowQueryTest' => $this->config->isQueryTestAllowed(),
        ];
    }
}
