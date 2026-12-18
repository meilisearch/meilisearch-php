<?php

declare(strict_types=1);

namespace Tests\Contracts;

use Meilisearch\Contracts\TemplateRenderResult;
use PHPUnit\Framework\TestCase;

final class TemplateRenderResultTest extends TestCase
{
    public function testStringTemplateAndRenderedResult(): void
    {
        $result = new TemplateRenderResult([
            'template' => '{{ doc.breed }} called {{ doc.name }}',
            'rendered' => 'Jack Russell called Iko',
        ]);

        self::assertSame('{{ doc.breed }} called {{ doc.name }}', $result->getTemplate());
        self::assertSame('Jack Russell called Iko', $result->getRendered());
    }

    public function testNullRenderedResult(): void
    {
        $result = new TemplateRenderResult([
            'template' => '{{ doc.name }}',
            'rendered' => null,
        ]);

        self::assertSame('{{ doc.name }}', $result->getTemplate());
        self::assertNull($result->getRendered());
    }

    public function testFragmentObjectTemplateAndRenderedResult(): void
    {
        $template = [
            'content' => [
                ['type' => 'text', 'text' => 'A {{ doc.breed }}'],
            ],
        ];
        $rendered = [
            'content' => [
                ['type' => 'text', 'text' => 'A Jack Russell'],
            ],
        ];

        $result = new TemplateRenderResult([
            'template' => $template,
            'rendered' => $rendered,
        ]);

        self::assertSame($template, $result->getTemplate());
        self::assertSame($rendered, $result->getRendered());
    }
}
