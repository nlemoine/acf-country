<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Tests\Integration\Core;

use n5s\AcfCountry\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function n5s\AcfCountry\get_countries;

final class CountriesTest extends TestCase
{
    public function testDefaultsToEnglish(): void
    {
        $countries = get_countries();

        $this->assertSame('France', $countries['FR']);
        $this->assertSame('South Africa', $countries['ZA']);
        $this->assertCount(250, $countries);
    }

    public function testUsesTheFullWordPressLocale(): void
    {
        $this->useLocale('pt_BR');

        $this->assertSame('Alemanha', get_countries()['DE']);
    }

    public function testFallsBackToTheLanguageCode(): void
    {
        // No data/de_DE_formal, so "de" is used.
        $this->useLocale('de_DE_formal');

        $this->assertSame('Deutschland', get_countries()['DE']);
    }

    public function testFallsBackToTheRegionalLocaleOfAVariant(): void
    {
        // No data/pt_PT_ao90: pt_PT is used, not Brazilian Portuguese (pt).
        $this->useLocale('pt_PT_ao90');

        $this->assertSame('Arménia', get_countries()['AM']);
    }

    public function testThreeLetterLanguagesDoNotFallBackToAnotherLanguage(): void
    {
        // No data/arg (Aragonese): "ar" is Arabic, so English must be used.
        $this->useLocale('arg');

        $this->assertSame('France', get_countries()['FR']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function wordPressThreeLetterLocales(): iterable
    {
        yield 'Belarusian' => ['bel', 'Францыя'];
        yield 'Moroccan Arabic' => ['ary', 'فرنسا'];
        yield 'Occitan' => ['oci', 'França'];
    }

    #[DataProvider('wordPressThreeLetterLocales')]
    public function testUsesTheCldrDataOfWordPressThreeLetterLocales(string $locale, string $france): void
    {
        $this->useLocale($locale);

        $this->assertSame($france, get_countries()['FR']);
    }

    public function testFallsBackToEnglishForUnknownLocales(): void
    {
        $this->useLocale('xx_XX');

        $this->assertSame('Germany', get_countries()['DE']);
    }

    public function testCountriesCanBeFiltered(): void
    {
        \add_filter('acf/country/countries', static fn (array $countries): array => \array_intersect_key(
            $countries,
            \array_flip(['FR', 'DE'])
        ));

        $this->assertSame(['FR' => 'France', 'DE' => 'Germany'], get_countries());
    }

    public function testEveryLocaleFileListsTheSameCountries(): void
    {
        $expected = \array_keys(require \dirname(__DIR__, 3) . '/data/en.php');
        \sort($expected);

        foreach (\glob(\dirname(__DIR__, 3) . '/data/*.php') ?: [] as $file) {
            $codes = \array_keys(require $file);
            \sort($codes);
            $this->assertSame($expected, $codes, $file);
        }
    }
}
