<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Controller\Adminhtml\Database;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Priyank\GeoIpRedirect\Model\GeoIpDatabaseManager;

class Download extends Action
{
    public const ADMIN_RESOURCE = 'Priyank_GeoIpRedirect::config';

    private JsonFactory $jsonFactory;
    private GeoIpDatabaseManager $dbManager;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        GeoIpDatabaseManager $dbManager
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->dbManager = $dbManager;
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        try {
            $status = $this->dbManager->downloadAndImport();
            return $result->setData([
                'success' => true,
                'message' => sprintf(
                    'GeoIP database imported (%.2f MB, updated %s, test %s).',
                    $status['size_mb'] ?? 0,
                    $status['updated_at'] ?? '',
                    $status['test_lookup'] ?? 'OK'
                ),
                'status' => $status,
            ]);
        } catch (\Throwable $e) {
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
