<?php
namespace Worldline\Connect\Sdk\Communication;

use CurlHandle;
use CurlMultiHandle;
use ErrorException;
use Exception;
use Robtimus\Multipart\MultipartFormData;
use UnexpectedValueException;
use Worldline\Connect\Sdk\CommunicatorConfiguration;
use Worldline\Connect\Sdk\Logging\BodyObfuscator;
use Worldline\Connect\Sdk\Logging\CommunicatorLogger;
use Worldline\Connect\Sdk\Logging\HeaderObfuscator;
use Worldline\Connect\Sdk\ProxyConfiguration;

/**
 * Class ApiException
 *
 * @package Worldline\Connect\Sdk\Communication
 */
class DefaultConnection implements Connection
{
    /**
     * @var CurlMultiHandle|null
     */
    protected ?CurlMultiHandle $multiHandle = null;

    /**
     * @var CommunicatorLogger|null
     */
    protected ?CommunicatorLogger $communicatorLogger = null;

    /**
     * @var CommunicatorLoggerHelper|null
     */
    private ?CommunicatorLoggerHelper $communicatorLoggerHelper = null;

    /**
     * @var int
     */
    private int $connectTimeout = -1;

    /**
     * @var int
     */
    private int $readTimeout = -1;

    /**
     * @var ProxyConfiguration|null
     */
    private ?ProxyConfiguration $proxyConfiguration = null;

    /**
     * @param CommunicatorConfiguration|null $communicatorConfiguration
     */
    public function __construct(?CommunicatorConfiguration $communicatorConfiguration = null)
    {
        if ($communicatorConfiguration) {
            $this->connectTimeout = $communicatorConfiguration->getConnectTimeout();
            $this->readTimeout = $communicatorConfiguration->getReadTimeout();
            $this->proxyConfiguration = $communicatorConfiguration->getProxyConfiguration();
        }
    }

    public function __destruct()
    {
        if (!is_null($this->multiHandle)) {
            curl_multi_close($this->multiHandle);
            $this->multiHandle = null;
        }
    }

    /**
     * @param string   $requestUri
     * @param string[] $requestHeaders
     * @param callable $responseHandler Callable accepting the response status code, a response body chunk and the response headers
     *
     * @return void
     */
    public function get(string $requestUri, array $requestHeaders, callable $responseHandler): void
    {
        $requestId = UuidGenerator::generatedUuid();
        $this->logRequest($requestId, 'GET', $requestUri, $requestHeaders);
        try {
            $response = $this->executeRequest('GET', $requestUri, $requestHeaders, '', $responseHandler);
            if ($response) {
                $this->logResponse($requestId, $requestUri, $response);
            }
        } catch (Exception $exception) {
            $this->logException($requestId, $requestUri, $exception);
            throw $exception;
        }
    }

    /**
     * @param string   $requestUri
     * @param string[] $requestHeaders
     * @param callable $responseHandler Callable accepting the response status code, a response body chunk and the response headers
     *
     * @return void
     */
    public function delete(string $requestUri, array $requestHeaders, callable $responseHandler): void
    {
        $requestId = UuidGenerator::generatedUuid();
        $this->logRequest($requestId, 'DELETE', $requestUri, $requestHeaders);
        try {
            $response = $this->executeRequest('DELETE', $requestUri, $requestHeaders, '', $responseHandler);
            if ($response) {
                $this->logResponse($requestId, $requestUri, $response);
            }
        } catch (Exception $exception) {
            $this->logException($requestId, $requestUri, $exception);
            throw $exception;
        }
    }

    /**
     * @param string                         $requestUri
     * @param string[]                       $requestHeaders
     * @param string|MultipartFormDataObject $body
     * @param callable                       $responseHandler Callable accepting the response status code,
     *                                                        a response body chunk and the response headers
     *
     * @return void
     */
    public function post(string $requestUri, array $requestHeaders, string|MultipartFormDataObject $body, callable $responseHandler): void
    {
        $requestId = UuidGenerator::generatedUuid();
        $bodyToLog = is_string($body) ? $body : '<binary content>';
        $this->logRequest($requestId, 'POST', $requestUri, $requestHeaders, $bodyToLog);
        try {
            $response = $this->executeRequest('POST', $requestUri, $requestHeaders, $body, $responseHandler);
            if ($response) {
                $this->logResponse($requestId, $requestUri, $response);
            }
        } catch (Exception $exception) {
            $this->logException($requestId, $requestUri, $exception);
            throw $exception;
        }
    }

    /**
     * @param string                         $requestUri
     * @param string[]                       $requestHeaders
     * @param string|MultipartFormDataObject $body
     * @param callable                       $responseHandler Callable accepting the response status code,
     *                                                        a response body chunk and the response headers
     *
     * @return void
     */
    public function put(string $requestUri, array $requestHeaders, string|MultipartFormDataObject $body, callable $responseHandler): void
    {
        $requestId = UuidGenerator::generatedUuid();
        $bodyToLog = is_string($body) ? $body : '<binary content>';
        $this->logRequest($requestId, 'PUT', $requestUri, $requestHeaders, $bodyToLog);
        try {
            $response = $this->executeRequest('PUT', $requestUri, $requestHeaders, $body, $responseHandler);
            if ($response) {
                $this->logResponse($requestId, $requestUri, $response);
            }
        } catch (Exception $exception) {
            $this->logException($requestId, $requestUri, $exception);
            throw $exception;
        }
    }

    /**
     * @param CommunicatorLogger $communicatorLogger
     *
     * @return void
     */
    public function enableLogging(CommunicatorLogger $communicatorLogger): void
    {
        $this->communicatorLogger = $communicatorLogger;
    }

    /**
     * @return void
     */
    public function disableLogging(): void
    {
        $this->communicatorLogger = null;
    }

    /**
     * @param string                         $httpMethod
     * @param string                         $requestUri
     * @param string[]                       $requestHeaders
     * @param string|MultipartFormDataObject $body
     * @param callable                       $responseHandler Callable accepting the response status code,
     *                                                        a response body chunk and the response headers
     *
     * @return ConnectionResponse|null
     * @throws ErrorException
     */
    protected function executeRequest(
        string                         $httpMethod,
        string                         $requestUri,
        array                          $requestHeaders,
        string|MultipartFormDataObject $body,
        callable                       $responseHandler
    ): ?ConnectionResponse {
        if (!in_array($httpMethod, array('GET', 'DELETE', 'POST', 'PUT'))) {
            throw new UnexpectedValueException(sprintf('Http method \'%s\' is not supported', $httpMethod));
        }
        $curlHandle = $this->getCurlHandle();
        $this->setCurlOptions($curlHandle, $httpMethod, $requestUri, $requestHeaders, $body);
        return $this->executeCurlHandle($curlHandle, $responseHandler);
    }

    /**
     * @return CurlHandle
     * @throws ErrorException
     */
    protected function getCurlHandle(): CurlHandle
    {
        $curlHandle = curl_init();
        if ($curlHandle === false) {
            throw new ErrorException('Cannot initialize cUrl curlHandle');
        }
        return $curlHandle;
    }

    /**
     * @param CurlMultiHandle $multiHandle
     *
     * @return void
     * @throws ErrorException
     */
    private function executeCurlHandleShared(CurlMultiHandle $multiHandle): void
    {
        $running = 0;
        do {
            $status = curl_multi_exec($multiHandle, $running);
            if ($status > CURLM_OK) {
                $errorMessage = 'cURL error ' . $status;
                if (function_exists('curl_multi_strerror')) {
                    $errorMessage .= ' (' . curl_multi_strerror($status) . ')';
                }
                throw new ErrorException($errorMessage);
            }
            $info = curl_multi_info_read($multiHandle);
            if ($info && isset($info['result']) && $info['result'] != CURLE_OK) {
                $errorMessage = 'cURL error ' . $info['result'];
                if (function_exists('curl_strerror')) {
                    $errorMessage .= ' (' . curl_strerror($info['result']) . ')';
                }
                throw new ErrorException($errorMessage);
            }
            curl_multi_select($multiHandle);
        } while ($running > 0);
    }

    /**
     * @param CurlHandle $curlHandle
     * @param callable   $responseHandler
     *
     * @return ConnectionResponse|null
     * @throws Exception
     */
    private function executeCurlHandle(CurlHandle $curlHandle, callable $responseHandler): ?ConnectionResponse
    {
        $multiHandle = $this->getCurlMultiHandle();
        curl_multi_add_handle($multiHandle, $curlHandle);

        $headerBuilder = new ResponseHeaderBuilder();
        $headerFunction = function ($ch, $data) use ($headerBuilder) {
            $headerBuilder->append($data);
            return strlen($data);
        };

        $responseBuilder = $this->communicatorLogger ? new ResponseBuilder() : null;
        $writeFunction = function ($ch, $data) use ($headerBuilder, $responseBuilder, $responseHandler) {
            $httpStatusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headers = $headerBuilder->getHeaders();
            call_user_func($responseHandler, $httpStatusCode, $data, $headers);
            if ($responseBuilder) {
                $responseBuilder->setHttpStatusCode($httpStatusCode);
                $responseBuilder->setHeaders($headers);
                if ($this->isBinaryResponse($headerBuilder)) {
                    $responseBuilder->setBody('<binary content>');
                } else {
                    $responseBuilder->appendBody($data);
                }
            }
            return strlen($data);
        };

        curl_setopt($curlHandle, CURLOPT_HEADERFUNCTION, $headerFunction);
        curl_setopt($curlHandle, CURLOPT_WRITEFUNCTION, $writeFunction);

        try {
            $this->executeCurlHandleShared($multiHandle);

            // always emit an empty chunk, to make sure that the status code and headers are sent,
            // even if there is no response body
            call_user_func($writeFunction, $curlHandle, '');

            curl_multi_remove_handle($multiHandle, $curlHandle);

            return $responseBuilder?->getResponse();
        } catch (Exception $e) {
            curl_multi_remove_handle($multiHandle, $curlHandle);

            throw $e;
        }
    }

    /**
     * @param CurlHandle                     $curlHandle
     * @param string                         $httpMethod
     * @param string                         $requestUri
     * @param string[]                       $requestHeaders
     * @param string|MultipartFormDataObject $body
     *
     * @return void
     */
    protected function setCurlOptions(
        CurlHandle                     $curlHandle,
        string                         $httpMethod,
        string                         $requestUri,
        array                          $requestHeaders,
        string|MultipartFormDataObject $body
    ): void {
        curl_setopt($curlHandle, CURLOPT_HEADER, false);
        curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curlHandle, CURLOPT_CUSTOMREQUEST, $httpMethod);
        curl_setopt($curlHandle, CURLOPT_URL, $requestUri);

        if ($this->connectTimeout > 0) {
            curl_setopt($curlHandle, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
        }
        if ($this->readTimeout > 0) {
            curl_setopt($curlHandle, CURLOPT_TIMEOUT, $this->readTimeout);
        }

        if (in_array($httpMethod, array('PUT', 'POST')) && $body) {
            if (is_string($body)) {
                curl_setopt($curlHandle, CURLOPT_POSTFIELDS, $body);
            } else {
                // MultipartFormDataObject
                $multipart = new MultipartFormData($body->getBoundary());
                foreach ($body->getValues() as $name => $value) {
                    $multipart->addValue($name, $value);
                }
                foreach ($body->getFiles() as $name => $file) {
                    $multipart->addFile($name, $file->getFileName(), $file->getContent(), $file->getContentType(), $file->getContentLength());
                }
                $multipart->finish();

                $contentLength = $multipart->getContentLength();
                if ($contentLength >= 0) {
                    $requestHeaders[] = 'Content-Length: ' . $contentLength;
                }
                curl_setopt($curlHandle, CURLOPT_READFUNCTION, array($multipart, 'curlRead'));
                curl_setopt($curlHandle, CURLOPT_UPLOAD, true);
            }
        }

        if (!empty($requestHeaders)) {
            curl_setopt($curlHandle, CURLOPT_HTTPHEADER, HttpHeaderHelper::generateRawHeaders($requestHeaders));
        }

        if (!is_null($this->proxyConfiguration)) {
            $curlProxy = $this->proxyConfiguration->getCurlProxy();
            if (!empty($curlProxy)) {
                curl_setopt($curlHandle, CURLOPT_PROXY, $curlProxy);
            }
            $curlProxyUserPwd = $this->proxyConfiguration->getCurlProxyUserPwd();
            if (!empty($curlProxyUserPwd)) {
                curl_setopt($curlHandle, CURLOPT_PROXYUSERPWD, $curlProxyUserPwd);
            }
        }
    }

    /**
     * @return CurlMultiHandle
     * @throws Exception
     */
    private function getCurlMultiHandle(): CurlMultiHandle
    {
        if (is_null($this->multiHandle)) {
            $this->multiHandle = curl_multi_init();
        }
        return $this->multiHandle;
    }

    /**
     * @param ResponseHeaderBuilder $headerBuilder
     *
     * @return bool
     */
    private function isBinaryResponse(ResponseHeaderBuilder $headerBuilder): bool
    {
        $contentType = $headerBuilder->getContentType();
        return $contentType
            // does not start with text/
            && strrpos($contentType, 'text/', -strlen($contentType)) === false
            // does not contain json
            && strrpos($contentType, 'json') === false
            // does not contain xml
            && strrpos($contentType, 'xml') === false;
    }

    /**
     * @param string $requestId
     * @param string $requestMethod
     * @param string $requestUri
     * @param array  $requestHeaders
     * @param string $requestBody
     *
     * @return void
     */
    protected function logRequest(
        string $requestId,
        string $requestMethod,
        string $requestUri,
        array  $requestHeaders,
        string $requestBody = ''
    ): void {
        if ($this->communicatorLogger) {
            $this->getCommunicatorLoggerHelper()->logRequest(
                $this->communicatorLogger,
                $requestId,
                $requestMethod,
                $requestUri,
                $requestHeaders,
                $requestBody
            );
        }
    }

    /**
     * @param string             $requestId
     * @param string             $requestUri
     * @param ConnectionResponse $response
     *
     * @return void
     */
    protected function logResponse(
        string             $requestId,
        string             $requestUri,
        ConnectionResponse $response
    ): void {
        if ($this->communicatorLogger) {
            $this->getCommunicatorLoggerHelper()->logResponse(
                $this->communicatorLogger,
                $requestId,
                $requestUri,
                $response
            );
        }
    }

    /**
     * @param string    $requestId
     * @param string    $requestUri
     * @param Exception $exception
     *
     * @return void
     */
    protected function logException(
        string    $requestId,
        string    $requestUri,
        Exception $exception
    ): void {
        if ($this->communicatorLogger) {
            $this->getCommunicatorLoggerHelper()->logException(
                $this->communicatorLogger,
                $requestId,
                $requestUri,
                $exception
            );
        }
    }

    /**
     * @return CommunicatorLoggerHelper
     */
    protected function getCommunicatorLoggerHelper(): CommunicatorLoggerHelper
    {
        if (is_null($this->communicatorLoggerHelper)) {
            $this->communicatorLoggerHelper = new CommunicatorLoggerHelper;
        }
        return $this->communicatorLoggerHelper;
    }

    /**
     * @param BodyObfuscator $bodyObfuscator
     *
     * @return void
     */
    public function setBodyObfuscator(BodyObfuscator $bodyObfuscator): void
    {
        $this->getCommunicatorLoggerHelper()->setBodyObfuscator($bodyObfuscator);
    }

    /**
     * @param HeaderObfuscator $headerObfuscator
     *
     * @return void
     */
    public function setHeaderObfuscator(HeaderObfuscator $headerObfuscator): void
    {
        $this->getCommunicatorLoggerHelper()->setHeaderObfuscator($headerObfuscator);
    }
}
