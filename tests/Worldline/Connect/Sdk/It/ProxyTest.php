<?php
namespace Worldline\Connect\Sdk\It;

use PHPUnit\Framework\Attributes\Group;
use Worldline\Connect\Sdk\ClientTestCase;
use Worldline\Connect\Sdk\V1\ApiException;
use Worldline\Connect\Sdk\V1\Merchant\Services\ConvertAmountParams;

#[Group('integration')]
class ProxyTest extends ClientTestCase
{
    /**
     * @throws ApiException
     */
    public function testConvertAmount(): void
    {
        $client = $this->getProxyClient();
        $merchantId = $this->getMerchantId();
        $convertAmountParams = new ConvertAmountParams();

        $convertAmountParams->amount = 1000;
        $convertAmountParams->source = "USD";
        $convertAmountParams->target = "EUR";

        $response = $client->v1()->merchant($merchantId)->services()->convertAmount($convertAmountParams);
        $this->assertNotNull($response->convertedAmount);
    }
}
