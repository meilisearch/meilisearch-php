<?php

declare(strict_types=1);

namespace Tests\Settings;

use Meilisearch\Contracts\Index\WordPosition;
use Tests\TestCase;

final class WordPositionTest extends TestCase
{
    public function testGetDefaultWordPosition(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $wordPosition = $index->getWordPosition();

        self::assertTrue($wordPosition->isEnabled());
        self::assertSame(['enabled' => true], $wordPosition->toArray());
    }

    public function testUpdateWordPosition(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $index->updateWordPosition(['enabled' => false])->wait();

        $wordPosition = $index->getWordPosition();

        self::assertFalse($wordPosition->isEnabled());
        self::assertSame(['enabled' => false], $wordPosition->toArray());
    }

    public function testUpdateWordPositionWithContract(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $index->updateWordPosition(new WordPosition(['enabled' => false]))->wait();

        $wordPosition = $index->getWordPosition();

        self::assertFalse($wordPosition->isEnabled());
        self::assertFalse($wordPosition['enabled']);
    }

    public function testUpdateWordPositionWithNullResetsToDefault(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $index->updateWordPosition(['enabled' => false])->wait();
        $index->updateWordPosition(['enabled' => null])->wait();

        self::assertSame(['enabled' => true], $index->getWordPosition()->toArray());
    }

    public function testResetWordPosition(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $index->updateWordPosition(['enabled' => false])->wait();
        $index->resetWordPosition()->wait();

        self::assertSame(['enabled' => true], $index->getWordPosition()->toArray());
    }

    public function testResetWordPositionThroughGlobalSettingsWithNull(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());

        $index->updateSettings(['wordPosition' => ['enabled' => false]])->wait();
        self::assertInstanceOf(WordPosition::class, $index->getSettings()['wordPosition']);
        self::assertFalse($index->getWordPosition()->isEnabled());

        $index->updateSettings(['wordPosition' => null])->wait();

        self::assertTrue($index->getWordPosition()->isEnabled());
    }
}
