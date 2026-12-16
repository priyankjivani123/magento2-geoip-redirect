<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class DetectionSource implements OptionSourceInterface
{
    public const AUTO = 'auto';
    public const HEADER_ONLY = 'header';
    public const MMDB_ONLY = 'mmdb';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::AUTO, 'label' => __('Auto (Cloudflare/Nginx Header -> Local MMDB)')],
            ['value' => self::MMDB_ONLY, 'label' => __('Local MMDB Database Only')],
            ['value' => self::HEADER_ONLY, 'label' => __('Cloudflare / Reverse-Proxy Header Only')],
        ];
    }
}
