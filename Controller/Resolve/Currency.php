<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Controller\Resolve;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Redirect as RedirectResult;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Priyank\GeoIpRedirect\Model\Config;

/**
 * Safely switches display currency and redirects back to the requested storefront URL.
 */
class Currency implements HttpGetActionInterface
{
    private HttpRequest $request;
    private RedirectFactory $redirectFactory;
    private StoreManagerInterface $storeManager;
    private CookieManagerInterface $cookieManager;
    private CookieMetadataFactory $cookieMetadataFactory;
    private Config $config;

    public function __construct(
        HttpRequest $request,
        RedirectFactory $redirectFactory,
        StoreManagerInterface $storeManager,
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        Config $config
    ) {
        $this->request = $request;
        $this->redirectFactory = $redirectFactory;
        $this->storeManager = $storeManager;
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->config = $config;
    }

    public function execute(): RedirectResult
    {
        $store = $this->storeManager->getStore();
        $currency = strtoupper(trim((string)$this->request->getParam('currency')));
        $allowed = $store->getAvailableCurrencyCodes(true);

        if ($currency !== '' && in_array($currency, $allowed, true)) {
            $store->setCurrentCurrencyCode($currency);
        }

        try {
            $meta = $this->cookieMetadataFactory->createPublicCookieMetadata()
                ->setDuration($this->config->getCookieLifetimeDays((int)$store->getId()) * 86400)
                ->setPath('/')
                ->setHttpOnly(false);
            $this->cookieManager->setPublicCookie(Config::COOKIE_DECIDED, 'currency', $meta);
        } catch (\Throwable $e) {
            // Safe fallback
        }

        $target = trim((string)$this->request->getParam('target'));
        $baseUrl = (string)$store->getBaseUrl();
        // Prevent open redirect: only allow same-host or relative paths
        $safeTarget = $baseUrl;
        if ($target !== '' && str_starts_with($target, '/')) {
            $safeTarget = rtrim($baseUrl, '/') . $target;
        } elseif ($target !== '' && parse_url($target, PHP_URL_HOST) === parse_url($baseUrl, PHP_URL_HOST)) {
            $safeTarget = $target;
        }

        $result = $this->redirectFactory->create();
        $result->setUrl($safeTarget);
        return $result;
    }
}
