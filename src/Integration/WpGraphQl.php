<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Integration;

use n5s\AcfCountry\Countries;
use n5s\AcfCountry\Flag;
use n5s\AcfCountry\ReturnFormat;
use WPGraphQL\Acf\FieldConfig;

/**
 * WPGraphQL for ACF 2+: country fields resolve to AcfCountry objects.
 *
 * The hook callback methods stay public so they can be removed with remove_action().
 *
 * @internal Not part of the public API; may change in minor versions.
 */
final readonly class WpGraphQl implements IntegrationInterface
{
    public const TYPE = 'AcfCountry';

    public function __construct(private Countries $countries)
    {
    }

    public function registerHooks(): void
    {
        \add_action('graphql_register_types', [$this, 'registerObjectType']);
        \add_action('wpgraphql/acf/registry_init', [$this, 'registerFieldType']);
    }

    public function registerObjectType(): void
    {
        // graphql_register_types is a WPGraphQL hook: no AcfCountry type without WPGraphQL for ACF.
        if (!\function_exists('register_graphql_acf_field_type')) {
            return;
        }

        \register_graphql_object_type(self::TYPE, [
            'description' => \__('A country selected in an ACF Country field.', 'acf-country'),
            'fields' => [
                'code' => [
                    'type' => ['non_null' => 'String'],
                    'description' => \__('ISO 3166-1 alpha-2 code.', 'acf-country'),
                ],
                'name' => [
                    'type' => 'String',
                    'description' => \__('Country name in the site language, null for an unknown code.', 'acf-country'),
                ],
                'emoji' => [
                    'type' => 'String',
                    'description' => \__('Emoji flag, empty for an unknown code.', 'acf-country'),
                ],
            ],
        ]);
    }

    public function registerFieldType(): void
    {
        \register_graphql_acf_field_type('country', [
            'graphql_type' => static fn (mixed $fieldConfig): mixed => self::isMultiple($fieldConfig)
                ? ['list_of' => self::TYPE]
                : self::TYPE,
            'resolve' => fn (mixed $root, mixed $args, mixed $context, mixed $info, mixed $fieldType, mixed $fieldConfig): ?array => $fieldConfig instanceof FieldConfig
                ? $this->resolve(
                    $fieldConfig->resolve_field($root, (array) $args, $context, $info),
                    self::isMultiple($fieldConfig),
                    $fieldConfig->get_acf_field(),
                    $root
                )
                : null,
        ]);
    }

    /**
     * @param array<string, mixed> $field The ACF field.
     * @param mixed                $root  The object or row the field belongs to.
     *
     * @return array{code: string, name: ?string, emoji: string}|list<array{code: string, name: ?string, emoji: string}>|null
     */
    public function resolve(mixed $value, bool $multiple, array $field = [], mixed $root = null): ?array
    {
        // Once per field: the acf/country/countries filter runs on each load.
        $names = $this->countries->all(\get_locale());
        $countries = [];
        foreach ($this->codes($value, $field, $root, $names) as $code) {
            $name = $names[$code] ?? null;
            $countries[] = ['code' => $code, 'name' => $name, 'emoji' => $name === null ? '' : Flag::fromCode($code)];
        }

        return $multiple ? $countries : ($countries[0] ?? null);
    }

    /**
     * The stored codes: top-level fields resolve them, rows of repeater, flexible content and clone fields pass the
     * formatted value down.
     *
     * @param array<string, mixed>  $field
     * @param array<string, string> $names Country names by code.
     *
     * @return list<string>
     */
    private function codes(mixed $value, array $field, mixed $root, array $names): array
    {
        $raw = self::rawRowValue($field, $root);
        if ($raw !== null) {
            $value = $raw;
        } elseif (\is_array($value) && \array_key_exists('value', $value)) {
            // A single value in the "array" return format.
            $value = [$value];
        }

        $format = ReturnFormat::fromField($field);
        $codes = [];
        foreach ((array) $value as $item) {
            if (\is_array($item)) {
                $item = $item['value'] ?? null;
            }
            if (\is_string($item) && $item !== '') {
                $codes[] = $raw === null ? self::codeOf($item, $format, $names) : \strtoupper($item);
            }
        }

        return $codes;
    }

    /**
     * The stored value of the row, when WPGraphQL for ACF passes it down (an internal key in 2.x and 3.x).
     *
     * @param array<string, mixed> $field
     */
    private static function rawRowValue(array $field, mixed $root): mixed
    {
        $key = $field['key'] ?? null;
        $row = \is_array($root) ? ($root['__wpgraphql_acf_raw_row'] ?? null) : null;

        return \is_string($key) && \is_array($row) ? ($row[$key] ?? null) : null;
    }

    /**
     * The code of a value: a known code as is, else the code of a formatted name or emoji flag.
     *
     * @param array<string, string> $names Country names by code.
     */
    private static function codeOf(string $value, ReturnFormat $format, array $names): string
    {
        $code = \strtoupper($value);
        if (isset($names[$code])) {
            return $code;
        }

        $found = match ($format) {
            ReturnFormat::Name => \array_search($value, $names, true),
            ReturnFormat::Emoji => Flag::toCode($value),
            default => null,
        };

        return \is_string($found) ? $found : $code;
    }

    private static function isMultiple(mixed $fieldConfig): bool
    {
        $acfField = $fieldConfig instanceof FieldConfig ? $fieldConfig->get_acf_field() : [];

        return !empty($acfField['multiple']);
    }
}
