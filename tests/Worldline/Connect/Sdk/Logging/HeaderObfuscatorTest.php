<?php
namespace Worldline\Connect\Sdk\Logging;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('obfuscation')]
class HeaderObfuscatorTest extends TestCase
{
    /**
     * @param string[] $headers
     * @param string[] $obfuscatedHeaders
     */
    #[DataProvider('headerObfuscatorProvider')]
    public function testHeaderObfuscator(
        array $headers,
        array $obfuscatedHeaders
    ): void {
        $headerObfuscator = new HeaderObfuscator();
        $this->assertEquals($obfuscatedHeaders, $headerObfuscator->obfuscateHeaders($headers));
    }

    /**
     * @return array
     */
    public static function headerObfuscatorProvider(): array
    {
        return array(
            array(
                array(),array()
            ),
            array(
                array('Authorization' => 'foo'),
                array('Authorization' => '********')
            ),
            array(
                array('authorization' => 'foo'),
                array('authorization' => '********')
            ),
            array(
                array('Authorisation' => 'foo'),
                array('Authorisation' => 'foo')
            ),
            array(
                array('Authorization' => 'foo', 'Content-Type' => 'application/json'),
                array('Authorization' => '********', 'Content-Type' => 'application/json')
            ),
            array(
                array(0 => 'HTTP/1.1 200 OK'),
                array(0 => 'HTTP/1.1 200 OK')
            ),
            array(
                array('Authorization' => array('foo', 'bar')),
                array('Authorization' => array('********', '********'))
            )
        );
    }
    /**
     * @param string[] $headers
     * @param string[] $obfuscatedHeaders
     */
    #[DataProvider('customHeaderObfuscatorProvider')]
    public function testCustomHeaderObfuscator(
        array $headers,
        array $obfuscatedHeaders
    ): void {
        $headerObfuscator = new HeaderObfuscator();
        $headerObfuscator->setCustomRule(
            'content-type',
            function ($value, $valueObfuscator) {
                return $valueObfuscator->obfuscateAll($value);
            }
        );
        $headerObfuscator->setCustomRule(
            'authorization',
            function () {
                return '*****';
            }
        );
        $this->assertEquals($obfuscatedHeaders, $headerObfuscator->obfuscateHeaders($headers));
    }

    /**
     * @return array
     */
    public static function customHeaderObfuscatorProvider(): array
    {
        return array(
            array(
                array(),array()
            ),
            array(
                array('Authorization' => 'foo'),
                array('Authorization' => '*****')
            ),
            array(
                array('authorization' => 'foo'),
                array('authorization' => '*****')
            ),
            array(
                array('Authorisation' => 'foo'),
                array('Authorisation' => 'foo')
            ),
            array(
                array('Authorization' => 'foo', 'Content-Type' => 'application/json'),
                array('Authorization' => '*****', 'Content-Type' => '****************')
            ),
            array(
                array(0 => 'HTTP/1.1 200 OK'),
                array(0 => 'HTTP/1.1 200 OK')
            ),
            array(
                array('Authorization' => array('foo', 'bar')),
                array('Authorization' => array('*****', '*****'))
            )
        );
    }
}
