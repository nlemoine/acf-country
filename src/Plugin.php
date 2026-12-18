<?php

declare(strict_types=1);

namespace n5s\AcfCountry;

use n5s\AcfCountry\Field\CountryField;
use n5s\AcfCountry\Integration\AdminColumns;
use n5s\AcfCountry\Integration\WpGraphQl;

/**
 * Wires the field and the integrations.
 */
final class Plugin
{
    /**
     * Integrations: their hooks only fire when the third-party plugin is active.
     *
     * @internal Not part of the public API; may change in minor versions.
     *
     * @var list<class-string<Integration\IntegrationInterface>>
     */
    public const INTEGRATIONS = [AdminColumns::class, WpGraphQl::class];

    private static ?self $instance = null;

    private bool $initialized = false;

    private function __construct(private readonly Container $container)
    {
    }

    public static function getInstance(): self
    {
        // src/ lives in the plugin directory.
        return self::$instance ??= new self(new Container(\dirname(__DIR__)));
    }

    /**
     * @internal Not part of the public API; may change in minor versions.
     */
    public function getContainer(): Container
    {
        return $this->container;
    }

    public function countries(): Countries
    {
        return $this->container->get(Countries::class);
    }

    public function init(): self
    {
        if ($this->initialized) {
            return $this;
        }

        $this->hookFieldType();

        foreach (self::INTEGRATIONS as $class) {
            $this->container->get($class)->registerHooks();
        }

        $this->initialized = true;

        return $this;
    }

    /**
     * Register the field type on acf/include_field_types, or right away when ACF already fired it: after a late boot,
     * or a get_field() call on plugins_loaded that made ACF load its field types early.
     */
    private function hookFieldType(): void
    {
        if (\did_action('acf/include_field_types')) {
            $this->registerFieldType();

            return;
        }

        \add_action('acf/include_field_types', [$this, 'registerFieldType']);
    }

    public function registerFieldType(): void
    {
        \acf_register_field_type($this->container->get(CountryField::class));
    }
}
