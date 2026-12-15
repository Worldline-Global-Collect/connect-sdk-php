<?php
namespace Worldline\Connect\Sdk\Communication;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use ReflectionMethod;
use Worldline\Connect\Sdk\Communicator;
use Worldline\Connect\Sdk\Logging\BodyObfuscator;
use Worldline\Connect\Sdk\Logging\HeaderObfuscator;
use Worldline\Connect\Sdk\TestCase;

#[Group('default_connection')]
class DefaultConnectionTest extends TestCase
{
    /** @var DefaultConnection */
    protected DefaultConnection $connection;

    public function setUp(): void
    {
        parent::setUp();
        $this->connection = new DefaultConnection();
        $this->connection->setBodyObfuscator(new BodyObfuscator());
        $this->connection->setHeaderObfuscator(new HeaderObfuscator());
    }

    public function testNonJson404(): void
    {
        $responseBuilder = new ResponseBuilder();
        $responseHandler = function ($httpStatusCode, $data, $headers) use ($responseBuilder) {
            $responseBuilder->setHttpStatusCode($httpStatusCode);
            $responseBuilder->setHeaders($headers);
            $responseBuilder->appendBody($data);
        };

        $this->connection->get($this->getHttpBinUrl() . '/status/404', [], $responseHandler);
        $this->assertEquals(404, $responseBuilder->getResponse()->getHttpStatusCode());
    }

    public function testTestConnection(): void
    {
        $responseBuilder = new ResponseBuilder();
        $responseHandler = function ($httpStatusCode, $data, $headers) use ($responseBuilder) {
            $responseBuilder->setHttpStatusCode($httpStatusCode);
            $responseBuilder->setHeaders($headers);
            $responseBuilder->appendBody($data);
        };

        $relativeUriPath = '/v1/' . $this->getMerchantId() . '/services/testconnection';
        $requestHeaders = $this->getRequestHeaders('GET', $relativeUriPath);
        $this->connection->get($this->getApiEndpoint() . $relativeUriPath, $requestHeaders, $responseHandler);
        $response = $responseBuilder->getResponse();
        $this->assertEquals(200, $response->getHttpStatusCode());
        $this->assertStringStartsWith('application/json', $response->getHeaderValue('Content-Type'));
        $this->assertEquals(array('result' => 'OK'), json_decode($response->getBody(), true));
    }

    public function testCurlErrors(): void
    {
        $expectedErrorCodesByDomain = array(
            '' => array(CURLE_URL_MALFORMAT),
            'foo://bar' => array(CURLE_UNSUPPORTED_PROTOCOL),
            'http://non-existing-domain' => array(CURLE_COULDNT_RESOLVE_HOST),
            'https://expired.badssl.com' => array(CURLE_SSL_CACERT, CURLE_SSL_CONNECT_ERROR)
        );
        foreach ($expectedErrorCodesByDomain as $domain => $expectedErrorCodes) {
            try {
                $responseHandler = function ($httpStatusCode, $data, $headers) {
                };

                $this->connection->get($domain, [], $responseHandler);
            } catch (ErrorException $e) {
                $expectedErrorMessages = array();
                foreach ($expectedErrorCodes as $expectedErrorCode) {
                    $expectedErrorMessage = 'cURL error ' . $expectedErrorCode;
                    if (function_exists('curl_strerror')) {
                        $expectedErrorMessage .= ' (' . curl_strerror($expectedErrorCode) . ')';
                    }
                    $expectedErrorMessages[] = $expectedErrorMessage;
                }
                $this->assertContains($e->getMessage(), $expectedErrorMessages);
                continue;
            }
            $this->fail('An expected exception has not been raised');
        }
    }

    public function testConnectTimeoutExceeded(): void
    {
        $communicatorConfiguration = $this->getCommunicatorConfiguration();
        // Without this connect timeout, a cURL error 7 (Couldn't connect to server) is thrown instead
        $communicatorConfiguration->setConnectTimeout(1);
        $communicatorConfiguration->setReadTimeout(-1);
        $this->connection = new DefaultConnection($communicatorConfiguration);
        try {
            $responseHandler = function ($httpStatusCode, $data, $headers) {
            };
            $startTime = time();
            $this->connection->get('https://www.example.org:12345', [], $responseHandler);
            $this->fail('Expected connect timeout error');
        } catch (ErrorException $e) {
            $endTime = time();
            $expectedErrorMessage1 = 'cURL error ' . CURLE_OPERATION_TIMEOUTED;
            $expectedErrorMessage2 = 'cURL error ' . CURLE_COULDNT_CONNECT;
            if (function_exists('curl_strerror')) {
                $expectedErrorMessage1 .= ' (' . curl_strerror(CURLE_OPERATION_TIMEOUTED) . ')';
                $expectedErrorMessage2 .= ' (' . curl_strerror(CURLE_COULDNT_CONNECT) . ')';
            }
            $expectedErrorMessagePattern = '/' . preg_quote($expectedErrorMessage1) . '|' . preg_quote($expectedErrorMessage2) . '/';
            $this->assertMatchesRegularExpression($expectedErrorMessagePattern, $e->getMessage());
            $this->assertTrue($endTime - $startTime <= 2, 'Connect timeout should occur within 2 seconds');
        }
    }

    public function testReadTimeoutExceeded(): void
    {
        $communicatorConfiguration = $this->getCommunicatorConfiguration();
        $communicatorConfiguration->setConnectTimeout(-1);
        $communicatorConfiguration->setReadTimeout(1);
        $this->connection = new DefaultConnection($communicatorConfiguration);
        try {
            $responseHandler = function ($httpStatusCode, $data, $headers) {
            };
            $this->connection->get($this->getHttpBinUrl() . '/delay/2', [], $responseHandler);
            $this->fail('Expected read timeout error');
        } catch (ErrorException $e) {
            $expectedErrorMessage = 'cURL error ' . CURLE_OPERATION_TIMEOUTED;
            if (function_exists('curl_strerror')) {
                $expectedErrorMessage .= ' (' . curl_strerror(CURLE_OPERATION_TIMEOUTED) . ')';
            }
            $this->assertEquals($expectedErrorMessage, $e->getMessage());
        }
    }

    /**
     * @param int $timeout
     * @param int $delay
     */
    #[DataProvider('timeoutAndDelayProvider')]
    public function testReadTimeoutNotExceeded(int $timeout, int $delay): void
    {
        $communicatorConfiguration = $this->getCommunicatorConfiguration();
        $communicatorConfiguration->setConnectTimeout(-1);
        $communicatorConfiguration->setReadTimeout($timeout);
        $this->connection = new DefaultConnection($communicatorConfiguration);
        $responseBuilder = new ResponseBuilder();
        $responseHandler = function ($httpStatusCode, $data, $headers) use ($responseBuilder) {
            $responseBuilder->setHttpStatusCode($httpStatusCode);
            $responseBuilder->setHeaders($headers);
        };
        $this->connection->get($this->getHttpBinUrl() .  '/delay/' . $delay, [], $responseHandler);
        $this->assertEquals(200, $responseBuilder->getResponse()->getHttpStatusCode());
    }

    public static function timeoutAndDelayProvider(): array
    {
        print "Returning timeouts and delays";
        return array(
            array(-1, 1), // no timeout
            array(0, 1),  // no timeout
            array(2, 1)   // delay < timeout
        );
    }

    private function getRequestHeaders(string $httpMethod, string $relativeUri, string $contentType = ''): array
    {
        $communicatorConfiguration = $this->getCommunicatorConfiguration();
        $communicator = new Communicator($communicatorConfiguration);
        $method = new ReflectionMethod($communicator, 'getRequestHeaders');
        return $method->invoke($communicator, $httpMethod, $relativeUri, $contentType);
    }
}
