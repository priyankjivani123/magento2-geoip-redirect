<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class DbProvider implements OptionSourceInterface
{
    public const DBIP_LITE = 'dbip_lite';
    public const MAXMIND = 'maxmind';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::DBIP_LITE, 'label' => __('DB-IP Country Lite MMDB (Free, No Key Required)')],
            ['value' => self::MAXMIND, 'label' => __('MaxMind GeoLite2 Country MMDB (License Key)')],
        ];
    }
}
