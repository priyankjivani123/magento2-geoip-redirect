<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ApplyLogic implements OptionSourceInterface
{
    public const ALL_URLS = 'all';
    public const EXCEPT_EXCLUDED = 'except_excluded';
    public const SPECIFIED_ONLY = 'specified_only';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::EXCEPT_EXCLUDED, 'label' => __('All URLs Except Excluded')],
            ['value' => self::SPECIFIED_ONLY, 'label' => __('Specified URLs Only')],
            ['value' => self::ALL_URLS, 'label' => __('All URLs')],
        ];
    }
}
