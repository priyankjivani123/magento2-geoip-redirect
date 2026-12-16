<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Controller\Adminhtml\Database;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Priyank\GeoIpRedirect\Model\RedirectEvaluator;

class Test extends Action
{
    public const ADMIN_RESOURCE = 'Priyank_GeoIpRedirect::config';

    private JsonFactory $jsonFactory;
    private RedirectEvaluator $evaluator;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        RedirectEvaluator $evaluator
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->evaluator = $evaluator;
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $ip = trim((string)$this->getRequest()->getParam('ip'));
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return $result->setData([
                'success' => false,
                'message' => 'Please enter a valid IPv4 or IPv6 address (e.g. 93.34.12.10 or 8.8.8.8).',
            ]);
        }

        try {
            /** @var HttpRequest $req */
            $req = $this->getRequest();
            $eval = $this->evaluator->evaluate($req, '/', $ip, null, true);
            return $result->setData([
                'success' => true,
                'data' => $eval,
            ]);
        } catch (\Throwable $e) {
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
