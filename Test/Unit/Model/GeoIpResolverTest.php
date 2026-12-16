<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Test\Unit\Model;

use Magento\Directory\Model\CountryFactory;
use PHPUnit\Framework\TestCase;
use Priyank\GeoIpRedirect\Model\Config;
use Priyank\GeoIpRedirect\Model\GeoIpDatabaseManager;
use Priyank\GeoIpRedirect\Model\GeoIpResolver;
use Psr\Log\LoggerInterface;

class GeoIpResolverTest extends TestCase
{
    public function testIsIpIgnoredMatchesSingleAndCidr(): void
    {
        $resolver = new GeoIpResolver(
            $this->createMock(Config::class),
            $this->createMock(GeoIpDatabaseManager::class),
            $this->createMock(CountryFactory::class),
            $this->createMock(LoggerInterface::class)
        );

        $rules = ['203.0.113.10', '198.51.100.0/24'];
        $this->assertTrue($resolver->isIpIgnored('203.0.113.10', $rules));
        $this->assertTrue($resolver->isIpIgnored('198.51.100.42', $rules));
        $this->assertFalse($resolver->isIpIgnored('198.51.101.42', $rules));
        $this->assertFalse($resolver->isIpIgnored('', $rules));
    }
}
