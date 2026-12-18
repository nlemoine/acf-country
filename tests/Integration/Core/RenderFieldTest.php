<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Tests\Integration\Core;

use n5s\AcfCountry\ReturnFormat;
use n5s\AcfCountry\Tests\TestCase;

use function Mantle\Testing\html_string;

final class RenderFieldTest extends TestCase
{
    public function testRendersASelectOfCountriesWithFlags(): void
    {
        $field = $this->registerField();
        $field['value'] = 'FR';

        $html = html_string(self::outputOf(static fn () => \acf_render_field($field)));

        $html->assertQuerySelectorCount('select option', 250);
        $option = $html->first_by_selector('option[value="FR"]');
        $this->assertSame('selected', $option->get_attribute('selected'));
        $this->assertSame("\u{1F1EB}\u{1F1F7}\u{00A0}\u{00A0}France", $option->text());
    }

    public function testUppercasesStoredValuesWhenRendering(): void
    {
        $field = $this->registerField(['multiple' => 1]);
        $field['value'] = ['fr', 'de'];

        $html = html_string(self::outputOf(static fn () => \acf_render_field($field)));

        $this->assertSame('selected', $html->first_by_selector('option[value="FR"]')->get_attribute('selected'));
        $this->assertSame('selected', $html->first_by_selector('option[value="DE"]')->get_attribute('selected'));
    }

    public function testKeepsStoredCodesThatAreNotListed(): void
    {
        // AC was listed in 2.x; FR is removed by a filter.
        \add_filter('acf/country/countries', static fn (array $countries): array => \array_diff_key($countries, ['FR' => true]));
        $field = $this->registerField(['multiple' => 1]);
        $field['value'] = ['ac', 'FR', 'DE'];

        $html = html_string(self::outputOf(static fn () => \acf_render_field($field)));

        // filter() rather than assertQuerySelectorCount(): see testShowsThe2xLabelFormatAsTheNameFormat.
        $this->assertCount(251, $html->filter('select option'));
        foreach (['AC' => 'AC', 'FR' => 'FR', 'DE' => "\u{1F1E9}\u{1F1EA}\u{00A0}\u{00A0}Germany"] as $code => $label) {
            $option = $html->first_by_selector("option[value=\"{$code}\"]");
            $this->assertSame('selected', $option->get_attribute('selected'), $code);
            $this->assertSame($label, $option->text());
        }
    }

    public function testRendersTheValidationAndPresentationSettings(): void
    {
        $field = $this->registerField();

        $this->assertStringContainsString('[allow_null]', self::outputOf(fn () => $this->fieldType()->render_field_validation_settings($field)));
        $this->assertStringContainsString('[ui]', self::outputOf(fn () => $this->fieldType()->render_field_presentation_settings($field)));
    }

    public function testShowsThe2xLabelFormatAsTheNameFormat(): void
    {
        // 2.x stored "label": the settings must check "name", else saving the field group switches to "array".
        $field = $this->registerField(['return_format' => 'label']);
        $this->assertSame(ReturnFormat::Name->value, $field['return_format']);

        $html = html_string(self::outputOf(fn () => $this->fieldType()->render_field_settings($field)));

        // filter() rather than assertQuerySelectorCount(), which re-parses the HTML and found nothing in CI.
        $this->assertCount(1, $html->filter('input[type="radio"][checked]'));
        $this->assertSame('checked', $html->first_by_selector('input[type="radio"][value="name"]')->get_attribute('checked'));

        $postId = self::factory()->post->create();
        \update_field($field['key'], 'FR', $postId);
        $this->assertSame('France', \get_field($field['key'], $postId));
    }

    public function testDecodesSettingsWhenTheFieldIsSaved(): void
    {
        $field = $this->fieldType()->update_field($this->registerField(['default_value' => "FR\nDE", 'multiple' => 1]));

        $this->assertSame(['FR', 'DE'], $field['default_value']);
    }

    public function testDoesNotStoreTheCountryList(): void
    {
        // The settings post the list in the admin's language: stored, it would change acf-json files with that language.
        $field = $this->fieldType()->update_field($this->registerField(['choices' => "FR : France\nDE : Germany"]));

        $this->assertSame([], $field['choices']);
    }

    public function testLoadsAnEmptyValueUnchanged(): void
    {
        $field = $this->registerField();

        $this->assertNull($this->fieldType()->load_value(null, self::factory()->post->create(), $field));
    }

    public function testSelectsALowercaseSingleValue(): void
    {
        $field = $this->registerField();
        $field['value'] = 'fr';

        $html = html_string(self::outputOf(static fn () => \acf_render_field($field)));

        $this->assertSame('selected', $html->first_by_selector('option[value="FR"]')->get_attribute('selected'));
    }
}
