<?php
namespace Worldline\Connect\Sdk\Logging;

use UnexpectedValueException;

/**
 * Class BodyObfuscator
 *
 * @package Worldline\Connect\Sdk\Logging
 */
class BodyObfuscator
{
    const MIME_APPLICATION_JSON = 'application/json';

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
     * @param string $contentType
     * @param string $body
     *
     * @return string
     */
    public function obfuscateBody(string $contentType, string $body): string
    {
        if (!$this->isJsonContentType($contentType)) {
            return $body;
        }
        $decodedJsonBody = json_decode($body);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $body;
        }
        return json_encode($this->obfuscateDecodedJsonPart($decodedJsonBody), JSON_PRETTY_PRINT);
    }

    private function isJsonContentType(string $contentType): bool
    {
        return $contentType === static::MIME_APPLICATION_JSON
            || str_starts_with($contentType, static::MIME_APPLICATION_JSON);
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    protected function obfuscateDecodedJsonPart(mixed $value): mixed
    {
        if (is_object($value)) {
            foreach ($value as $propertyName => $propertyValue) {
                if (is_scalar($propertyValue)) {
                    $value->$propertyName = $this->obfuscateScalarValue($propertyName, $propertyValue);
                } else {
                    $value->$propertyName = $this->obfuscateDecodedJsonPart($propertyValue);
                }
            }
        }
        if (is_array($value)) {
            foreach ($value as $elementKey => &$elementValue) {
                if (is_scalar($elementValue)) {
                    $elementValue = $this->obfuscateScalarValue($elementKey, $elementValue);
                } else {
                    $elementValue = $this->obfuscateDecodedJsonPart($elementValue);
                }
            }
        }
        return $value;
    }

    /**
     * @param string $key
     * @param scalar $value
     *
     * @return scalar
     */
    protected function obfuscateScalarValue(string $key, mixed $value): mixed
    {
        if (!is_scalar($value)) {
            throw new UnexpectedValueException('scalar value expected');
        }
        $lowerKey = mb_strtolower($key, 'UTF-8');
        if (isset($this->customRules[$lowerKey])) {
            return call_user_func($this->customRules[$lowerKey], $value, $this->valueObfuscator);
        }
        return match ($lowerKey) {
            'keyid', 'secretkey', 'publickey', 'userauthenticationtoken', 'encryptedpayload', 'decryptedpayload', 'encryptedcustomerinput'
            => $this->valueObfuscator->obfuscateFixedLength(8),
            'cvv', 'value'
            => $this->valueObfuscator->obfuscateAll(strval($value)),
            'bin'
            => $this->valueObfuscator->obfuscateAllKeepStart(strval($value), 6),
            'accountnumber', 'cardnumber', 'iban', 'reformattedaccountnumber'
            => $this->valueObfuscator->obfuscateAllKeepEnd(strval($value), 4),
            'expirydate'
            => $this->valueObfuscator->obfuscateAllKeepEnd(strval($value), 2),
            default
            => $value,
        };
    }

    /**
     * @param string   $propertyName
     * @param callable $customRule
     *
     * @return void
     */
    public function setCustomRule(string $propertyName, callable $customRule): void
    {
        $lowerName = mb_strtolower($propertyName, 'UTF-8');
        $this->customRules[$lowerName] = $customRule;
    }
}
