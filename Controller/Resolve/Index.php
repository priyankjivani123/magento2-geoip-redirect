<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Controller\Resolve;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Json as JsonResult;
use Magento\Framework\Controller\Result\JsonFactory;
use Priyank\GeoIpRedirect\Model\RedirectEvaluator;

/**
 * FPC/Varnish-safe non-cacheable JSON endpoint for first-visit GeoIP evaluation.
 */
class Index implements HttpGetActionInterface
{
    private HttpRequest $request;
    private JsonFactory $jsonFactory;
    private RedirectEvaluator $evaluator;

    public function __construct(
        HttpRequest $request,
        JsonFactory $jsonFactory,
        RedirectEvaluator $evaluator
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->evaluator = $evaluator;
    }

    public function execute(): JsonResult
    {
        $path = (string)($this->request->getParam('path') ?: '/');
        $testCountry = $this->request->getParam('test_country');
        $testCountry = is_string($testCountry) && trim($testCountry) !== '' ? trim($testCountry) : null;

        $payload = $this->evaluator->evaluate($this->request, $path, null, $testCountry, false);

        // Strip raw client IP from public storefront response for privacy
        unset($payload['ip']);

        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $result->setHeader('Pragma', 'no-cache', true);
        $result->setData($payload);
        return $result;
    }
}
