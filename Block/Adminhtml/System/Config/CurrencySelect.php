<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Block\Adminhtml\System\Config;

use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;
use Magento\Store\Model\StoreManagerInterface;

class CurrencySelect extends Select
{
    private StoreManagerInterface $storeManager;

    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    public function setInputName(string $value): self
    {
        return $this->setName($value);
    }

    public function setInputId(string $value): self
    {
        return $this->setId($value);
    }

    public function _toHtml(): string
    {
        if (!$this->getOptions()) {
            $codes = [];
            foreach ($this->storeManager->getStores() as $store) {
                foreach ($store->getAvailableCurrencyCodes(true) as $code) {
                    $codes[$code] = $code;
                }
            }
            if (empty($codes)) {
                $codes = ['EUR' => 'EUR', 'USD' => 'USD', 'GBP' => 'GBP'];
            }
            ksort($codes);
            foreach ($codes as $code) {
                $this->addOption((string)$code, (string)$code);
            }
        }
        return parent::_toHtml();
    }
}
