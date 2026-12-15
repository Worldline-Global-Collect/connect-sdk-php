<?php
namespace Worldline\Connect\Sdk\Communication;

use PHPUnit\Framework\TestCase;

class HttpHeaderHelperTest extends TestCase
{
    public function testGenerateStatusLine(): void
    {
        $rawHeaders = array('HTTP/1.0 200 OK');
        $headers = array('HTTP/1.0 200 OK');
        $this->assertEquals($rawHeaders, HttpHeaderHelper::generateRawHeaders($headers));
    }

    public function testParseStatusLine(): void
    {
        $rawHeaders = array('HTTP/1.0 200 OK');
        $headers = array('HTTP/1.0 200 OK');
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeaders));
    }

    public function testGenerateContentTypeHeader(): void
    {
        $rawHeaders = array('Content-Type: text/html');
        $headers = array('Content-Type' => 'text/html');
        $this->assertEquals($rawHeaders, HttpHeaderHelper::generateRawHeaders($headers));
    }

    public function testParseContentTypeHeader(): void
    {
        $rawHeaders = array('Content-Type: text/html');
        $headers = array('Content-Type' => 'text/html');
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeaders));
    }

    public function testGenerateDuplicateHeader(): void
    {
        $rawHeaders = array('Cache-Control: no-cache', 'Cache-Control: no-store');
        $headers = array('Cache-Control' => array('no-cache', 'no-store'));
        $this->assertEquals($rawHeaders, HttpHeaderHelper::generateRawHeaders($headers));
    }

    public function testParseDuplicateHeader(): void
    {
        $rawHeaders = array('Cache-Control: no-cache', 'Cache-Control: no-store');
        $headers = array('Cache-Control' => array('no-cache', 'no-store'));
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeaders));
    }

    public function testGenerateMultiLineHeader(): void
    {
        $rawHeaders = array('Powered-By: Acme', "\tInc.");
        $headers = array('Powered-By' => "Acme\r\n\tInc.");
        $this->assertEquals($rawHeaders, HttpHeaderHelper::generateRawHeaders($headers));
    }

    public function testParseMultiLineHeader(): void
    {
        $rawHeaders = array('Powered-By: Acme', "\tInc.");
        $headers = array('Powered-By' => "Acme\r\n\tInc.");
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeaders));
    }

    public function testGenerateStatusLineAndContentTypeHeader(): void
    {
        $rawHeaders = array('HTTP/1.0 200 OK', 'Content-Type: text/html');
        $headers = array('HTTP/1.0 200 OK', 'Content-Type' => 'text/html');
        $this->assertEquals($rawHeaders, HttpHeaderHelper::generateRawHeaders($headers));
    }

    public function testParseStatusLineAndContentTypeHeader(): void
    {
        $rawHeaders = array('HTTP/1.0 200 OK', 'Content-Type: text/html');
        $headers = array('HTTP/1.0 200 OK', 'Content-Type' => 'text/html');
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeaders));
    }

    public function testGenerateParseStatusLineAndSimpleHeaders(): void
    {
        $headers = array(
            0 => 'HTTP/1.1 200 OK',
            'Date' => 'Wed, 23 Mar 2016 20:43:06 GMT',
            'Content-Type' => 'application/json',
            'X-Powered-By' => 'Servlet/3.0 JSP/2.2'
        );
        $rawHeader = HttpHeaderHelper::generateRawHeaders($headers);
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeader));
    }

    public function testGenerateParseStatusLineAndDuplicateHeaders(): void
    {
        $headers = array(
            0 => 'HTTP/1.1 200 OK',
            'Date' => 'Wed, 23 Mar 2016 20:43:06 GMT',
            'Content-Type' => 'application/json',
            'Cache-Control' => array('no-cache', 'no-store')
        );
        $rawHeader = HttpHeaderHelper::generateRawHeaders($headers);
        $this->assertEquals($headers, HttpHeaderHelper::parseRawHeaders($rawHeader));
    }
}
