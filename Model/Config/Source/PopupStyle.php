<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class PopupStyle implements OptionSourceInterface
{
    public const MODAL = 'modal';
    public const TOPBAR = 'topbar';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::MODAL, 'label' => __('Centered Modal Dialog')],
            ['value' => self::TOPBAR, 'label' => __('Top Notification Bar')],
        ];
    }
}
