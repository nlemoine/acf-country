<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Tests\Integration\Core;

use n5s\AcfCountry\Tests\TestCase;

final class ValidationTest extends TestCase
{
    public function testAcceptsAValidCountryCode(): void
    {
        $field = $this->registerField();

        $this->assertTrue($this->fieldType()->validate_value(true, 'FR', $field, 'acf[field]'));
    }

    public function testAcceptsValidCountryCodes(): void
    {
        $field = $this->registerField(['multiple' => 1]);

        $this->assertTrue($this->fieldType()->validate_value(true, ['FR', 'DE'], $field, 'acf[field]'));
    }

    public function testAcceptsAnEmptyValue(): void
    {
        $field = $this->registerField();

        $this->assertTrue($this->fieldType()->validate_value(true, '', $field, 'acf[field]'));
    }

    public function testRejectsAnInvalidCountryCode(): void
    {
        $field = $this->registerField();

        $this->assertSame('FRA is not a valid country code', $this->fieldType()->validate_value(true, 'FRA', $field, 'acf[field]'));
        $this->assertSame('1 is not a valid country code', $this->fieldType()->validate_value(true, '1', $field, 'acf[field]'));
        $this->assertSame("FR\n is not a valid country code", $this->fieldType()->validate_value(true, "FR\n", $field, 'acf[field]'));
    }

    public function testListsOnlyTheInvalidCountryCode(): void
    {
        $field = $this->registerField(['multiple' => 1]);

        $this->assertSame('FRA is not a valid country code', $this->fieldType()->validate_value(true, ['FR', 'FRA'], $field, 'acf[field]'));
    }

    public function testListsOnlyTheInvalidCountryCodes(): void
    {
        $field = $this->registerField(['multiple' => 1]);

        $this->assertSame('FRA, D1 are not valid country codes', $this->fieldType()->validate_value(true, ['FR', 'FRA', 'DE', 'D1'], $field, 'acf[field]'));
    }

    public function testAcceptsLowercaseCountryCodes(): void
    {
        $field = $this->registerField(['multiple' => 1]);

        $this->assertTrue($this->fieldType()->validate_value(true, 'fr', $field, 'acf[field]'));
        $this->assertTrue($this->fieldType()->validate_value(true, ['fr', 'DE'], $field, 'acf[field]'));
    }

    public function testRejectsNonStringValues(): void
    {
        $field = $this->registerField(['multiple' => 1]);

        $this->assertSame('array is not a valid country code', $this->fieldType()->validate_value(true, [['FR']], $field, 'acf[field]'));
    }

    public function testEscapesInvalidValuesInTheMessage(): void
    {
        $field = $this->registerField();

        $this->assertSame('&lt;b&gt; is not a valid country code', $this->fieldType()->validate_value(true, '<b>', $field, 'acf[field]'));
    }

    public function testKeepsAnEarlierValidationError(): void
    {
        $field = $this->registerField();

        $this->assertSame('Required', $this->fieldType()->validate_value('Required', '', $field, 'acf[field]'));
    }

    public function testAcceptsACodeThatIsNotListed(): void
    {
        // A code removed by the filter, or dropped from the data since it was stored, must survive a save.
        \add_filter('acf/country/countries', static fn (array $countries): array => \array_diff_key($countries, ['FR' => true]));
        $field = $this->registerField(['multiple' => 1]);

        $this->assertTrue($this->fieldType()->validate_value(true, 'FR', $field, 'acf[field]'));
        $this->assertTrue($this->fieldType()->validate_value(true, ['ZZ', 'DE'], $field, 'acf[field]'));
    }
}
