<?php

declare(strict_types=1);

namespace Tests\Settings;

use Tests\TestCase;

final class SettingsTest extends TestCase
{
    public const DEFAULT_RANKING_RULES = [
        'words',
        'typo',
        'proximity',
        'attributeRank',
        'sort',
        'wordPosition',
        'exactness',
    ];

    public const DEFAULT_TYPO_TOLERANCE = [
        'enabled' => true,
        'minWordSizeForTypos' => [
            'oneTypo' => 5,
            'twoTypos' => 9,
        ],
        'disableOnWords' => [],
        'disableOnAttributes' => [],
        'disableOnNumbers' => false,
    ];

    public const DEFAULT_SEARCHABLE_ATTRIBUTES = ['*'];
    public const DEFAULT_DISPLAYED_ATTRIBUTES = ['*'];
    public const DEFAULT_FACET_SEARCH = true;
    public const DEFAULT_PREFIX_SEARCH = 'indexingTime';

    public function testGetDefaultSettings(): void
    {
        $primaryKey = 'ObjectID';
        $settingA = $this
            ->createEmptyIndex($this->safeIndexName('books-1'))
            ->getSettings();
        $settingB = $this
            ->createEmptyIndex(
                $this->safeIndexName('books-1'),
                ['primaryKey' => $primaryKey]
            )->getSettings();

        self::assertSame(self::DEFAULT_RANKING_RULES, $settingA['rankingRules']);
        self::assertNull($settingA['distinctAttribute']);
        self::assertIsArray($settingA['searchableAttributes']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settingA['searchableAttributes']);
        self::assertIsArray($settingA['displayedAttributes']);
        self::assertSame(self::DEFAULT_DISPLAYED_ATTRIBUTES, $settingA['displayedAttributes']);
        self::assertIsArray($settingA['stopWords']);
        self::assertCount(0, $settingA['stopWords']);
        self::assertIsIterable($settingA['synonyms']);
        self::assertSame([], iterator_to_array($settingA['synonyms']));
        self::assertIsArray($settingA['filterableAttributes']);
        self::assertCount(0, $settingA['filterableAttributes']);
        self::assertIsArray($settingA['sortableAttributes']);
        self::assertCount(0, $settingA['sortableAttributes']);
        self::assertIsIterable($settingA['typoTolerance']);
        self::assertSame(self::DEFAULT_TYPO_TOLERANCE, iterator_to_array($settingA['typoTolerance']));
        self::assertSame(self::DEFAULT_FACET_SEARCH, $settingA['facetSearch']);
        self::assertSame(self::DEFAULT_PREFIX_SEARCH, $settingA['prefixSearch']);
        self::assertSame(self::DEFAULT_RANKING_RULES, $settingB['rankingRules']);
        self::assertNull($settingB['distinctAttribute']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settingB['searchableAttributes']);
        self::assertSame(self::DEFAULT_DISPLAYED_ATTRIBUTES, $settingB['displayedAttributes']);
        self::assertIsArray($settingB['stopWords']);
        self::assertCount(0, $settingB['stopWords']);
        self::assertIsIterable($settingB['synonyms']);
        self::assertSame([], iterator_to_array($settingB['synonyms']));
        self::assertIsArray($settingB['filterableAttributes']);
        self::assertCount(0, $settingB['filterableAttributes']);
        self::assertIsArray($settingB['sortableAttributes']);
        self::assertCount(0, $settingB['sortableAttributes']);
        self::assertIsIterable($settingB['typoTolerance']);
        self::assertSame(self::DEFAULT_TYPO_TOLERANCE, iterator_to_array($settingB['typoTolerance']));
        self::assertSame(self::DEFAULT_FACET_SEARCH, $settingB['facetSearch']);
        self::assertSame(self::DEFAULT_PREFIX_SEARCH, $settingB['prefixSearch']);
    }

    public function testUpdateSettings(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());
        $promise = $index->updateSettings([
            'distinctAttribute' => 'title',
            'rankingRules' => ['title:asc', 'typo'],
            'stopWords' => ['the'],
            'facetSearch' => false,
            'prefixSearch' => 'disabled',
        ]);
        $this->assertIsValidPromise($promise);
        $index->waitForTask($promise['taskUid']);

        $settings = $index->getSettings();

        self::assertSame(['title:asc', 'typo'], $settings['rankingRules']);
        self::assertSame('title', $settings['distinctAttribute']);
        self::assertIsArray($settings['searchableAttributes']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settings['searchableAttributes']);
        self::assertIsArray($settings['displayedAttributes']);
        self::assertSame(self::DEFAULT_DISPLAYED_ATTRIBUTES, $settings['displayedAttributes']);
        self::assertSame(['the'], $settings['stopWords']);
        self::assertIsIterable($settings['synonyms']);
        self::assertSame([], iterator_to_array($settings['synonyms']));
        self::assertIsArray($settings['filterableAttributes']);
        self::assertCount(0, $settings['filterableAttributes']);
        self::assertIsArray($settings['sortableAttributes']);
        self::assertCount(0, $settings['sortableAttributes']);
        self::assertSame(self::DEFAULT_TYPO_TOLERANCE, iterator_to_array($settings['typoTolerance']));
        self::assertFalse($settings['facetSearch']);
        self::assertSame('disabled', $settings['prefixSearch']);
    }

    public function testUpdateSettingsWithoutOverwritingThem(): void
    {
        $new_typo_tolerance = [
            'enabled' => true,
            'minWordSizeForTypos' => [
                'oneTypo' => 5,
                'twoTypos' => 9,
            ],
            'disableOnWords' => [],
            'disableOnAttributes' => [],
            'disableOnNumbers' => false,
        ];

        $index = $this->createEmptyIndex($this->safeIndexName());
        $promise = $index->updateSettings([
            'distinctAttribute' => 'title',
            'rankingRules' => ['title:asc', 'typo'],
            'stopWords' => ['the'],
            'typoTolerance' => $new_typo_tolerance,
        ]);

        $this->assertIsValidPromise($promise);
        $index->waitForTask($promise['taskUid']);

        $promise = $index->updateSettings([
            'searchableAttributes' => ['title'],
        ]);

        $this->assertIsValidPromise($promise);
        $index->waitForTask($promise['taskUid']);

        $settings = $index->getSettings();

        self::assertSame(['title:asc', 'typo'], $settings['rankingRules']);
        self::assertSame('title', $settings['distinctAttribute']);
        self::assertSame(['title'], $settings['searchableAttributes']);
        self::assertIsArray($settings['displayedAttributes']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settings['displayedAttributes']);
        self::assertSame(['the'], $settings['stopWords']);
        self::assertIsIterable($settings['synonyms']);
        self::assertSame([], iterator_to_array($settings['synonyms']));
        self::assertIsArray($settings['filterableAttributes']);
        self::assertCount(0, $settings['filterableAttributes']);
        self::assertIsArray($settings['sortableAttributes']);
        self::assertCount(0, $settings['sortableAttributes']);
        self::assertSame($new_typo_tolerance, iterator_to_array($settings['typoTolerance']));
    }

    public function testResetSettings(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName());
        $promise = $index->updateSettings([
            'distinctAttribute' => 'title',
            'rankingRules' => ['title:asc', 'typo'],
            'stopWords' => ['the'],
        ]);
        $this->assertIsValidPromise($promise);
        $index->waitForTask($promise['taskUid']);

        $promise = $index->resetSettings();

        $this->assertIsValidPromise($promise);
        $index->waitForTask($promise['taskUid']);

        $settings = $index->getSettings();

        self::assertSame(self::DEFAULT_RANKING_RULES, $settings['rankingRules']);
        self::assertNull($settings['distinctAttribute']);
        self::assertIsArray($settings['searchableAttributes']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settings['searchableAttributes']);
        self::assertIsArray($settings['displayedAttributes']);
        self::assertSame(self::DEFAULT_SEARCHABLE_ATTRIBUTES, $settings['displayedAttributes']);
        self::assertIsArray($settings['stopWords']);
        self::assertCount(0, $settings['stopWords']);
        self::assertIsIterable($settings['synonyms']);
        self::assertSame([], iterator_to_array($settings['synonyms']));
        self::assertIsArray($settings['filterableAttributes']);
        self::assertCount(0, $settings['filterableAttributes']);
        self::assertIsArray($settings['sortableAttributes']);
        self::assertCount(0, $settings['sortableAttributes']);
        self::assertSame(self::DEFAULT_TYPO_TOLERANCE, iterator_to_array($settings['typoTolerance']));
        self::assertSame(self::DEFAULT_FACET_SEARCH, $settings['facetSearch']);
        self::assertSame(self::DEFAULT_PREFIX_SEARCH, $settings['prefixSearch']);
    }
}
