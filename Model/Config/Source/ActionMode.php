<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ActionMode implements OptionSourceInterface
{
    public const MODE_REDIRECT = 'redirect';
    public const MODE_POPUP = 'popup';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::MODE_POPUP, 'label' => __('Confirmation Popup (Recommended)')],
            ['value' => self::MODE_REDIRECT, 'label' => __('Automatic Redirect')],
        ];
    }
}
