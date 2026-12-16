<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Plugin;

use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Controller\Store\Redirect;
use Priyank\GeoIpRedirect\Model\Config;

/**
 * Respects manual Store Switcher choices by setting the GeoIP decision cookie.
 */
class StoreSwitchPlugin
{
    private CookieManagerInterface $cookieManager;
    private CookieMetadataFactory $cookieMetadataFactory;
    private Config $config;

    public function __construct(
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        Config $config
    ) {
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->config = $config;
    }

    public function beforeExecute(Redirect $subject): void
    {
        try {
            $days = $this->config->getCookieLifetimeDays();
            $meta = $this->cookieMetadataFactory->createPublicCookieMetadata()
                ->setDuration($days * 86400)
                ->setPath('/')
                ->setHttpOnly(false);
            $this->cookieManager->setPublicCookie(Config::COOKIE_DECIDED, 'manual', $meta);
        } catch (\Throwable $e) {
            // Never interrupt store switching on cookie error
        }
    }
}
