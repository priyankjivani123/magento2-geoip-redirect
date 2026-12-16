<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

class UrlMapping extends AbstractFieldArray
{
    protected function _prepareToRender(): void
    {
        $this->addColumn('countries', [
            'label' => __('Country Codes (ISO-2, comma-separated)'),
            'class' => 'required-entry',
            'style' => 'width: 220px',
        ]);
        $this->addColumn('target_url', [
            'label' => __('Target URL (https://...)'),
            'class' => 'required-entry validate-url',
            'style' => 'width: 300px',
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add URL Rule');
    }
}
