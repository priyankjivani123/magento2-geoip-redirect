<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;

class CurrencyMapping extends AbstractFieldArray
{
    private ?CurrencySelect $currencyRenderer = null;

    protected function _prepareToRender(): void
    {
        $this->addColumn('countries', [
            'label' => __('Country Codes (ISO-2, comma-separated)'),
            'class' => 'required-entry',
            'style' => 'width: 240px',
        ]);
        $this->addColumn('currency', [
            'label' => __('Target Currency'),
            'renderer' => $this->getCurrencyRenderer(),
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add Currency Rule');
    }

    protected function _prepareArrayRow(DataObject $row): void
    {
        $options = [];
        $currency = $row->getData('currency');
        if ($currency !== null) {
            $options['option_' . $this->getCurrencyRenderer()->calcOptionHash((string)$currency)] = 'selected="selected"';
        }
        $row->setData('option_extra_attrs', $options);
    }

    private function getCurrencyRenderer(): CurrencySelect
    {
        if ($this->currencyRenderer === null) {
            $this->currencyRenderer = $this->getLayout()->createBlock(
                CurrencySelect::class,
                '',
                ['data' => ['is_render_to_js_template' => true]]
            );
        }
        return $this->currencyRenderer;
    }
}
