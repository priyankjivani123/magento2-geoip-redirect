<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;

class StoreMapping extends AbstractFieldArray
{
    private ?StoreSelect $storeRenderer = null;

    protected function _prepareToRender(): void
    {
        $this->addColumn('countries', [
            'label' => __('Country Codes (ISO-2, comma-separated)'),
            'class' => 'required-entry',
            'style' => 'width: 240px',
        ]);
        $this->addColumn('store_id', [
            'label' => __('Target Store View'),
            'renderer' => $this->getStoreRenderer(),
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add Store Rule');
    }

    protected function _prepareArrayRow(DataObject $row): void
    {
        $options = [];
        $storeId = $row->getData('store_id');
        if ($storeId !== null) {
            $options['option_' . $this->getStoreRenderer()->calcOptionHash((string)$storeId)] = 'selected="selected"';
        }
        $row->setData('option_extra_attrs', $options);
    }

    private function getStoreRenderer(): StoreSelect
    {
        if ($this->storeRenderer === null) {
            $this->storeRenderer = $this->getLayout()->createBlock(
                StoreSelect::class,
                '',
                ['data' => ['is_render_to_js_template' => true]]
            );
        }
        return $this->storeRenderer;
    }
}
