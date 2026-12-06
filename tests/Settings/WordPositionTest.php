<?php

declare(strict_types=1);

namespace Tests\Settings;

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
        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getWordPosition());
    }

    public function testUpdateWordPosition(): void
    {
        $this->index->updateWordPosition(['enabled' => false])->wait();

        self::assertSame(['enabled' => false], $this->index->getWordPosition());
    }

    public function testResetWordPosition(): void
    {
        $this->index->updateWordPosition(['enabled' => false])->wait();
        $this->index->resetWordPosition()->wait();

        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getWordPosition());
    }

    public function testUpdateWordPositionThroughGlobalSettings(): void
    {
        $this->index->updateSettings(['wordPosition' => ['enabled' => false]])->wait();

        self::assertSame(['enabled' => false], $this->index->getSettings()['wordPosition']);

        $this->index->resetSettings()->wait();

        self::assertSame(self::DEFAULT_WORD_POSITION, $this->index->getSettings()['wordPosition']);
    }
}
