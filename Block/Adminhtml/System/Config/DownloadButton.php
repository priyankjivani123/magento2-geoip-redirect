<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Priyank\GeoIpRedirect\Model\GeoIpDatabaseManager;

class DownloadButton extends Field
{
    protected $_template = 'Priyank_GeoIpRedirect::system/config/download_button.phtml';

    private GeoIpDatabaseManager $dbManager;

    public function __construct(
        Context $context,
        GeoIpDatabaseManager $dbManager,
        array $data = []
    ) {
        $this->dbManager = $dbManager;
        parent::__construct($context, $data);
    }

    public function render(AbstractElement $element): string
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();
        return parent::render($element);
    }

    protected function _getElementHtml(AbstractElement $element): string
    {
        return $this->_toHtml();
    }

    public function getAjaxUrl(): string
    {
        return $this->getUrl('priyank_geoip/database/download');
    }

    public function getDbStatus(): array
    {
        return $this->dbManager->getStatus();
    }
}
