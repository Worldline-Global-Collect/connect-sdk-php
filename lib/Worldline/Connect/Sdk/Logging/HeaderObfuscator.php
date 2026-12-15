<?php
namespace Worldline\Connect\Sdk\Logging;

/**
 * Class HeaderObfuscator
 *
 * @package Worldline\Connect\Sdk\Logging
 */
class HeaderObfuscator
{
    /**
     * @var ValueObfuscator
     */
    protected ValueObfuscator $valueObfuscator;

    /**
     * @var array<string, callable>
     */
    private array $customRules = array();

    public function __construct()
    {
        $this->valueObfuscator = new ValueObfuscator();
    }

    /**
     * @param string[] $headers
     *
     * @return string[]
     */
    public function obfuscateHeaders(array $headers): array
    {
        foreach ($headers as $headerName => &$headerValue) {
            $headerValue = $this->obfuscateHeaderValue($headerName, $headerValue);
        }
        return $headers;
    }

    /**
     * @param string       $key
     * @param array|string $value
     *
     * @return array|string
     */
    protected function obfuscateHeaderValue(string $key, array|string $value): array|string
    {
        $lowerKey = mb_strtolower($key, 'UTF-8');
        if (isset($this->customRules[$lowerKey])) {
            return $this->replaceHeaderValueWithCustomRule($value, $this->customRules[$lowerKey]);
        }
        return match ($lowerKey) {
            'authorization', 'www-authenticate', 'proxy-authenticate', 'proxy-authorization', 'x-gcs-authentication-token', 'x-gcs-callerpassword'
            => $this->replaceHeaderValueWithFixedNumberOfCharacters($value, 8),
            default
            => $value,
        };
    }

    /**
     * @param array|string $value
     * @param int          $numberOfCharacters
     *
     * @return array|string
     */
    protected function replaceHeaderValueWithFixedNumberOfCharacters(array|string $value, int $numberOfCharacters): array|string
    {
        if (is_array($value)) {
            return array_fill(0, count($value), $this->valueObfuscator->obfuscateFixedLength($numberOfCharacters));
        } else {
            return $this->valueObfuscator->obfuscateFixedLength($numberOfCharacters);
        }
    }

    /**
     * @param array|string $value
     * @param callable     $customRule
     *
     * @return array|string
     */
    protected function replaceHeaderValueWithCustomRule(array|string $value, callable $customRule): array|string
    {
        if (is_array($value)) {
            return array_map(
                function ($v) use ($customRule) {
                    return call_user_func($customRule, $v, $this->valueObfuscator);
                },
                $value
            );
        } else {
            return call_user_func($customRule, $value, $this->valueObfuscator);
        }
    }

    /**
     * @param string   $headerName
     * @param callable $customRule
     *
     * @return void
     */
    public function setCustomRule(string $headerName, callable $customRule): void
    {
        $lowerName = mb_strtolower($headerName, 'UTF-8');
        $this->customRules[$lowerName] = $customRule;
    }
}
