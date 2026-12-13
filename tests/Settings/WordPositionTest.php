<?php

declare(strict_types=1);

namespace Tests\Settings;

use Meilisearch\Contracts\Index\WordPosition;
use Meilisearch\Endpoints\Index;
use Tests\TestCase;

final class WordPositionTest extends TestCase
{
    private Index $index;

    public const DEFAULT_WORD_POSITION = [
        'enabled' => true,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->index = $this->createEmptyIndex($this->safeIndexName());
    }

    public function testGetDefaultWordPosition(): void
    {
        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getWordPosition()->toArray());
    }

    public function testUpdateWordPosition(): void
    {
        $this->index->updateWordPosition(['enabled' => false])->wait();

        self::assertSame(['enabled' => false], $this->index->getWordPosition()->toArray());
    }

    public function testUpdateWordPositionWithContract(): void
    {
        $this->index->updateWordPosition(new WordPosition(['enabled' => false]))->wait();

        self::assertFalse($this->index->getWordPosition()['enabled']);
    }

    public function testResetWordPosition(): void
    {
        $this->index->updateWordPosition(['enabled' => false])->wait();
        $this->index->resetWordPosition()->wait();

        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getWordPosition()->toArray());
    }

    public function testUpdateWordPositionThroughGlobalSettings(): void
    {
        $this->index->updateSettings(['wordPosition' => ['enabled' => false]])->wait();

        $settings = $this->index->getSettings();
        self::assertInstanceOf(WordPosition::class, $settings['wordPosition']);
        self::assertSame(['enabled' => false], $settings->toArray()['wordPosition']);

        $this->index->resetSettings()->wait();

        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getSettings()->toArray()['wordPosition']);
    }
}
