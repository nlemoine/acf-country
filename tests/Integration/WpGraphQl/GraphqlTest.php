<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Tests\Integration\WpGraphQl;

use n5s\AcfCountry\Integration\WpGraphQl;
use n5s\AcfCountry\Plugin;
use n5s\AcfCountry\ReturnFormat;
use n5s\AcfCountry\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class GraphqlTest extends TestCase
{
    private const QUERY = <<<'GRAPHQL'
        query ($id: ID!) {
          post(id: $id, idType: DATABASE_ID) {
            countryDetails { country { code name emoji } }
          }
        }
        GRAPHQL;

    protected function setUp(): void
    {
        parent::setUp();

        // Local field groups outlive a test: earlier groups would shadow the GraphQL names of this one.
        \acf_get_local_store('groups')->reset();
        \acf_get_local_store('fields')->reset();
    }

    protected function tearDown(): void
    {
        // The show_in_graphql groups of this test must not leak into later tests.
        \acf_get_local_store('groups')->reset();
        \acf_get_local_store('fields')->reset();

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function returnFormats(): iterable
    {
        foreach (ReturnFormat::cases() as $format) {
            yield $format->value => [$format->value];
        }
    }

    #[DataProvider('returnFormats')]
    public function testSingleField(string $format): void
    {
        $postId = $this->postWithCountry(['return_format' => $format], 'FR');

        $this->assertSame(
            ['code' => 'FR', 'name' => 'France', 'emoji' => "\u{1F1EB}\u{1F1F7}"],
            $this->country($postId)
        );
    }

    public function testMultipleField(): void
    {
        $postId = $this->postWithCountry(['multiple' => 1], ['FR', 'DE']);

        $this->assertSame(
            [
                ['code' => 'FR', 'name' => 'France', 'emoji' => "\u{1F1EB}\u{1F1F7}"],
                ['code' => 'DE', 'name' => 'Germany', 'emoji' => "\u{1F1E9}\u{1F1EA}"],
            ],
            $this->country($postId)
        );
    }

    public function testEmptySingleField(): void
    {
        $this->assertNull($this->country($this->postWithCountry([], '')));
    }

    public function testEmptyMultipleField(): void
    {
        $this->assertSame([], $this->country($this->postWithCountry(['multiple' => 1], [])));
    }

    public function testUnknownCode(): void
    {
        $postId = $this->postWithCountry([], 'FR');
        \update_post_meta($postId, 'country', 'ZZ');

        $this->assertSame(['code' => 'ZZ', 'name' => null, 'emoji' => ''], $this->country($postId));
    }

    public function testNamesUseTheSiteLanguage(): void
    {
        $this->useLocale('fr_FR');

        $this->assertSame('Allemagne', $this->country($this->postWithCountry([], 'DE'))['name'] ?? null);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function formattedRowValues(): iterable
    {
        yield 'value' => [ReturnFormat::Value->value, 'FR'];
        yield 'array' => [ReturnFormat::Array->value, ['value' => 'FR', 'label' => 'France']];
        yield 'name' => [ReturnFormat::Name->value, 'France'];
        yield 'emoji' => [ReturnFormat::Emoji->value, "\u{1F1EB}\u{1F1F7}"];
        yield 'label (2.x)' => ['label', 'France'];
    }

    /**
     * Rows of repeater, flexible content and clone fields pass the formatted value down.
     */
    #[DataProvider('formattedRowValues')]
    public function testResolvesAFormattedRowValue(string $format, mixed $value): void
    {
        $this->assertSame(
            ['code' => 'FR', 'name' => 'France', 'emoji' => "\u{1F1EB}\u{1F1F7}"],
            $this->integration()->resolve($value, false, ['return_format' => $format])
        );
    }

    public function testResolvesFormattedMultipleRowValues(): void
    {
        $this->assertSame(
            ['FR', 'DE'],
            \array_column($this->integration()->resolve(['France', 'Germany'], true, ['return_format' => ReturnFormat::Name->value]) ?? [], 'code')
        );
        $this->assertSame(
            ['FR', 'DE'],
            \array_column($this->integration()->resolve([['value' => 'FR', 'label' => 'France'], ['value' => 'DE', 'label' => 'Germany']], true) ?? [], 'code')
        );
    }

    public function testFiltersTheCountryListOncePerField(): void
    {
        $calls = 0;
        \add_filter('acf/country/countries', static function (array $countries) use (&$calls): array {
            ++$calls;

            return $countries;
        });

        $this->assertCount(2, $this->integration()->resolve(["\u{1F1EB}\u{1F1F7}", "\u{1F1E9}\u{1F1EA}"], true, ['return_format' => ReturnFormat::Emoji->value]) ?? []);
        $this->assertSame(1, $calls);
    }

    public function testPrefersTheStoredValueOfTheRow(): void
    {
        $field = ['key' => 'field_row_country', 'return_format' => ReturnFormat::Name->value];
        $root = ['__wpgraphql_acf_raw_row' => ['field_row_country' => 'ZZ']];

        // An unknown code is formatted as itself: only the stored value tells it apart from a name.
        $this->assertSame(['code' => 'ZZ', 'name' => null, 'emoji' => ''], $this->integration()->resolve('ZZ', false, $field, $root));
        $this->assertSame([], $this->integration()->resolve('France', true, $field, ['__wpgraphql_acf_raw_row' => ['field_row_country' => []]]));
    }

    public function testResolvesNothingForAnInvalidValue(): void
    {
        $this->assertNull($this->integration()->resolve(1, false));
        $this->assertNull($this->integration()->resolve(['', null], false));
    }

    #[DataProvider('returnFormats')]
    public function testResolvesRepeaterRows(string $format): void
    {
        if (!\class_exists('acf_field_repeater')) {
            $this->markTestSkipped('Needs ACF PRO: run composer test:acf-pro.');
        }

        $single = 'field_row_country_' . $format;
        $multiple = 'field_row_countries_' . $format;
        $field = $this->registerField(
            [
                'name' => 'rows',
                'type' => 'repeater',
                'show_in_graphql' => 1,
                'graphql_field_name' => 'rows',
                'sub_fields' => [
                    [
                        'key' => $single,
                        'name' => 'country',
                        'label' => 'Country',
                        'type' => 'country',
                        'return_format' => $format,
                        'show_in_graphql' => 1,
                        'graphql_field_name' => 'country',
                    ],
                    [
                        'key' => $multiple,
                        'name' => 'countries',
                        'label' => 'Countries',
                        'type' => 'country',
                        'multiple' => 1,
                        'return_format' => $format,
                        'show_in_graphql' => 1,
                        'graphql_field_name' => 'countries',
                    ],
                ],
            ],
            ['show_in_graphql' => 1, 'graphql_field_name' => 'countryDetails']
        );
        \WPGraphQL::clear_schema();
        $postId = self::factory()->post->create(['post_status' => 'publish']);
        \update_field($field['key'], [[$single => 'FR', $multiple => ['DE', 'JP']], [$single => 'DE', $multiple => []]], $postId);

        $result = \graphql([
            'query' => 'query ($id: ID!) { post(id: $id, idType: DATABASE_ID) { countryDetails { rows { country { code name } countries { code } } } } }',
            'variables' => ['id' => $postId],
        ]);

        $this->assertArrayNotHasKey('errors', $result, (string) \json_encode($result['errors'] ?? []));
        $this->assertSame(
            [
                ['country' => ['code' => 'FR', 'name' => 'France'], 'countries' => [['code' => 'DE'], ['code' => 'JP']]],
                ['country' => ['code' => 'DE', 'name' => 'Germany'], 'countries' => []],
            ],
            $result['data']['post']['countryDetails']['rows']
        );
    }

    public function testSchemaDeclaresTheType(): void
    {
        $this->postWithCountry([], 'FR');

        // WPGraphQL disables public introspection by default.
        $this->acting_as('administrator');
        $result = \graphql(['query' => '{ __type(name: "AcfCountry") { fields { name } } }']);

        $this->assertArrayNotHasKey('errors', $result, \json_encode($result['errors'] ?? []));
        // Introspection lists fields alphabetically.
        $names = \array_column($result['data']['__type']['fields'] ?? [], 'name');
        \sort($names);
        $this->assertSame(['code', 'emoji', 'name'], $names);
    }

    /**
     * @param array<string, mixed> $settings
     * @param string|list<string> $value
     */
    private function postWithCountry(array $settings, string|array $value): int
    {
        $field = $this->registerField(
            ['name' => 'country', 'show_in_graphql' => 1, 'graphql_field_name' => 'country'] + $settings,
            ['show_in_graphql' => 1, 'graphql_field_name' => 'countryDetails']
        );
        \WPGraphQL::clear_schema();

        $postId = self::factory()->post->create(['post_status' => 'publish']);
        \update_field($field['key'], $value, $postId);

        return $postId;
    }

    /**
     * @return array<string, mixed>|list<array<string, mixed>>|null
     */
    private function country(int $postId): ?array
    {
        $result = \graphql(['query' => self::QUERY, 'variables' => ['id' => $postId]]);
        $this->assertArrayNotHasKey('errors', $result, \json_encode($result['errors'] ?? []));

        return $result['data']['post']['countryDetails']['country'];
    }

    private function integration(): WpGraphQl
    {
        return Plugin::getInstance()->getContainer()->get(WpGraphQl::class);
    }
}
