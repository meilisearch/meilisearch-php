<?php

declare(strict_types=1);

namespace Tests\Contracts;

use Meilisearch\Contracts\Index\WordPosition;
use Meilisearch\Exceptions\LogicException;
use PHPUnit\Framework\TestCase;

final class WordPositionTest extends TestCase
{
    public function testIsEnabledAndToArray(): void
    {
        $enabled = new WordPosition(['enabled' => true]);
        self::assertTrue($enabled->isEnabled());
        self::assertTrue($enabled['enabled']);
        self::assertSame(['enabled' => true], $enabled->toArray());

        $disabled = new WordPosition(['enabled' => false]);
        self::assertFalse($disabled->isEnabled());
        self::assertFalse($disabled['enabled']);
        self::assertSame(['enabled' => false], $disabled->toArray());

        $reset = new WordPosition(['enabled' => null]);
        self::assertNull($reset->isEnabled());
        self::assertTrue(isset($reset['enabled']));
        self::assertNull($reset['enabled']);
        self::assertSame(['enabled' => null], $reset->toArray());

        $empty = new WordPosition();
        self::assertNull($empty->isEnabled());
        self::assertFalse(isset($empty['enabled']));
        self::assertSame([], $empty->toArray());
    }

    public function testJsonEncodeSerializesAsObject(): void
    {
        self::assertSame('{}', json_encode(new WordPosition(), \JSON_THROW_ON_ERROR));
        self::assertSame('{"enabled":false}', json_encode(new WordPosition(['enabled' => false]), \JSON_THROW_ON_ERROR));
        self::assertSame('{"enabled":null}', json_encode(new WordPosition(['enabled' => null]), \JSON_THROW_ON_ERROR));
    }

    public function testReadOnlyArrayAccessPreventsMutation(): void
    {
        $wordPosition = new WordPosition(['enabled' => true]);

        $this->expectException(LogicException::class);
        $wordPosition['enabled'] = false;
    }
}
