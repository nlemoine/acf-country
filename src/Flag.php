<?php

declare(strict_types=1);

namespace n5s\AcfCountry;

/**
 * Emoji flags: a flag is the pair of regional indicator symbols matching a country code.
 */
final class Flag
{
    private const REGIONAL_INDICATOR_A = 0x1F1E6;

    public static function fromCode(string $code): string
    {
        if (\preg_match('/^[A-Za-z]{2}\z/', $code) !== 1) {
            return '';
        }

        $code = \strtoupper($code);
        $offset = self::REGIONAL_INDICATOR_A - \ord('A');

        return \html_entity_decode(
            \sprintf('&#%d;&#%d;', $offset + \ord($code[0]), $offset + \ord($code[1])),
            \ENT_QUOTES,
            'UTF-8'
        );
    }

    /**
     * The country code of an emoji flag, null for anything else.
     */
    public static function toCode(string $flag): ?string
    {
        // A regional indicator symbol, U+1F1E6 to U+1F1FF, is F0 9F 87 A6 to F0 9F 87 BF in UTF-8.
        if (\preg_match('/^\xF0\x9F\x87([\xA6-\xBF])\xF0\x9F\x87([\xA6-\xBF])\z/', $flag, $matches) !== 1) {
            return null;
        }

        return \chr(\ord($matches[1]) - 0xA6 + \ord('A')) . \chr(\ord($matches[2]) - 0xA6 + \ord('A'));
    }
}
