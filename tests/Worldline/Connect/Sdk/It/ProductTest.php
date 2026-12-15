<?php
namespace Worldline\Connect\Sdk\It;

use PHPUnit\Framework\Attributes\Group;
use Worldline\Connect\Sdk\ClientTestCase;
use Worldline\Connect\Sdk\V1\ApiException;
use Worldline\Connect\Sdk\V1\Merchant\Products\DirectoryParams;
use Worldline\Connect\Sdk\V1\Merchant\Products\FindProductsParams;

#[Group('integration')]
class ProductTest extends ClientTestCase
{
    /**
     * @throws ApiException
     */
    public function testRetrievePaymentProducts(): void
    {
        $client = $this->getClient();
        $merchantId = $this->getMerchantId();
        $findParams = new FindProductsParams();

        $findParams->currencyCode = "EUR";
        $findParams->countryCode = "NL";

        $paymentProducts = $client->v1()->merchant($merchantId)->products()->find($findParams);
        $this->assertNotEmpty($paymentProducts->paymentProducts);
    }

    /**
     * @throws ApiException
     */
    public function testRetrievePaymentProductDirectory(): void
    {
        $client = $this->getClient();
        $merchantId = $this->getMerchantId();
        $directoryParams = new DirectoryParams();

        $directoryParams->currencyCode = "EUR";
        $directoryParams->countryCode = "NL";

        $productDirectory = $client->v1()->merchant($merchantId)->products()->directory(809, $directoryParams);
        $this->assertNotEmpty($productDirectory->entries);
    }
}
