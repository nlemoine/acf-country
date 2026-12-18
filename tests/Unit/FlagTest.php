<?php

declare(strict_types=1);

namespace n5s\AcfCountry\Tests\Unit;

use n5s\AcfCountry\Flag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FlagTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function codes(): iterable
    {
        yield 'uppercase' => ['FR', "\u{1F1EB}\u{1F1F7}"];
        yield 'lowercase' => ['fr', "\u{1F1EB}\u{1F1F7}"];
        yield 'mixed case' => ['jP', "\u{1F1EF}\u{1F1F5}"];
        yield 'empty' => ['', ''];
        yield 'three letters' => ['FRA', ''];
        yield 'digits' => ['12', ''];
        yield 'non-ASCII letter' => ['é', ''];
        yield 'spaces' => [' FR', ''];
        yield 'trailing newline' => ["FR\n", ''];
    }

    #[DataProvider('codes')]
    public function testFromCode(string $code, string $expected): void
    {
        $this->assertSame($expected, Flag::fromCode($code));
    }

    public function testToCodeReversesEveryFlag(): void
    {
        foreach (\range('A', 'Z') as $first) {
            foreach (\range('A', 'Z') as $second) {
                $this->assertSame($first . $second, Flag::toCode(Flag::fromCode($first . $second)));
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notFlags(): iterable
    {
        yield 'empty' => [''];
        yield 'code' => ['FR'];
        yield 'one regional indicator' => ["\u{1F1EB}"];
        yield 'three regional indicators' => ["\u{1F1EB}\u{1F1F7}\u{1F1EB}"];
        yield 'other emoji' => ["\u{1F600}\u{1F600}"];
        yield 'trailing newline' => ["\u{1F1EB}\u{1F1F7}\n"];
    }

    #[DataProvider('notFlags')]
    public function testToCodeRejectsAnythingElse(string $value): void
    {
        $this->assertNull(Flag::toCode($value));
    }
}
