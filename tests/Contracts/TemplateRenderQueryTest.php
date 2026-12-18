<?php

declare(strict_types=1);

namespace Tests\Contracts;

use Meilisearch\Contracts\TemplateRenderQuery;
use PHPUnit\Framework\TestCase;

final class TemplateRenderQueryTest extends TestCase
{
    public function testToArrayWithInlineTemplateAndInlineInput(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
            ['kind' => 'inlineDocument', 'inline' => ['name' => 'John']],
        );

        $result = $query->toArray();

        self::assertSame([
            'template' => ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
            'input' => ['kind' => 'inlineDocument', 'inline' => ['name' => 'John']],
        ], $result);
    }

    public function testToArrayWithDocumentTemplateAndIndexDocumentInput(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'documentTemplate', 'indexUid' => 'movies', 'embedder' => 'myEmbedder'],
            ['kind' => 'indexDocument', 'indexUid' => 'movies', 'id' => '2'],
        );

        $result = $query->toArray();

        self::assertSame([
            'template' => ['kind' => 'documentTemplate', 'indexUid' => 'movies', 'embedder' => 'myEmbedder'],
            'input' => ['kind' => 'indexDocument', 'indexUid' => 'movies', 'id' => '2'],
        ], $result);
    }

    public function testToArrayOmitsInputWhenNotSet(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
            // input omitted — not passed
        );

        $result = $query->toArray();

        self::assertArrayNotHasKey('input', $result);
        self::assertSame([
            'template' => ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
        ], $result);
    }

    public function testToArrayIncludesNullInputWhenExplicitlySet(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
            null,
        );

        $result = $query->toArray();

        self::assertArrayHasKey('input', $result);
        self::assertNull($result['input']);
    }

    public function testSetTemplateAndSetInputOverrideValues(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.name }}'],
        );

        $query
            ->setTemplate(['kind' => 'chatDocumentTemplate', 'indexUid' => 'movies', 'documentTemplateMaxBytes' => 200])
            ->setInput(['kind' => 'inlineSearch', 'inline' => ['q' => 'batman', 'media' => ['breed' => 'jack russell']]]);

        self::assertSame([
            'template' => ['kind' => 'chatDocumentTemplate', 'indexUid' => 'movies', 'documentTemplateMaxBytes' => 200],
            'input' => ['kind' => 'inlineSearch', 'inline' => ['q' => 'batman', 'media' => ['breed' => 'jack russell']]],
        ], $query->toArray());

        $query->setInput(null);

        self::assertSame([
            'template' => ['kind' => 'chatDocumentTemplate', 'indexUid' => 'movies', 'documentTemplateMaxBytes' => 200],
            'input' => null,
        ], $query->toArray());
    }

    public function testToArrayWithFragmentTemplates(): void
    {
        $indexingFragmentQuery = new TemplateRenderQuery(
            ['kind' => 'indexingFragment', 'indexUid' => 'dogs', 'embedder' => 'multi', 'fragment' => 'captionedImage'],
            ['kind' => 'inlineDocument', 'inline' => ['breed' => 'jack russell']],
        );

        self::assertSame([
            'template' => ['kind' => 'indexingFragment', 'indexUid' => 'dogs', 'embedder' => 'multi', 'fragment' => 'captionedImage'],
            'input' => ['kind' => 'inlineDocument', 'inline' => ['breed' => 'jack russell']],
        ], $indexingFragmentQuery->toArray());

        $searchFragmentQuery = new TemplateRenderQuery(
            ['kind' => 'searchFragment', 'indexUid' => 'dogs', 'embedder' => 'multi', 'fragment' => 'justBreed'],
            ['kind' => 'inlineSearch', 'inline' => ['media' => ['breed' => 'jack russell']]],
        );

        self::assertSame([
            'template' => ['kind' => 'searchFragment', 'indexUid' => 'dogs', 'embedder' => 'multi', 'fragment' => 'justBreed'],
            'input' => ['kind' => 'inlineSearch', 'inline' => ['media' => ['breed' => 'jack russell']]],
        ], $searchFragmentQuery->toArray());

        $inlineFragmentQuery = new TemplateRenderQuery(
            ['kind' => 'inlineFragment', 'inline' => ['text' => 'A {{ doc.breed }}']],
            ['kind' => 'inlineDocument', 'inline' => ['breed' => 'jack russell']],
        );

        self::assertSame([
            'template' => ['kind' => 'inlineFragment', 'inline' => ['text' => 'A {{ doc.breed }}']],
            'input' => ['kind' => 'inlineDocument', 'inline' => ['breed' => 'jack russell']],
        ], $inlineFragmentQuery->toArray());
    }
}
