<?php

declare(strict_types=1);

namespace Tests\Endpoints;

use Meilisearch\Contracts\TemplateRenderQuery;
use Meilisearch\Http\Client;
use Tests\TestCase;

final class TemplatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $http->patch('/experimental-features', ['renderRoute' => true]);
    }

    protected function tearDown(): void
    {
        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $http->patch('/experimental-features', ['renderRoute' => false]);

        parent::tearDown();
    }

    public function testCanRenderInlineTemplate(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.breed }} called {{ doc.name }}'],
            ['kind' => 'inlineDocument', 'inline' => ['breed' => 'Jack Russell', 'name' => 'Iko']],
        );

        $response = $this->client->renderTemplate($query);

        self::assertSame('{{ doc.breed }} called {{ doc.name }}', $response->getTemplate());
        self::assertSame('Jack Russell called Iko', $response->getRendered());
    }

    public function testCanRenderTemplateWithNullInput(): void
    {
        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.breed }} called {{ doc.name }}'],
            null,
        );

        $response = $this->client->renderTemplate($query);

        self::assertSame('{{ doc.breed }} called {{ doc.name }}', $response->getTemplate());
        self::assertNull($response->getRendered());
    }

    public function testCanRenderInlineTemplateWithIndexDocument(): void
    {
        $index = $this->createEmptyIndex($this->safeIndexName('dogs'));
        $index->addDocuments([
            ['id' => 1, 'breed' => 'Jack Russell', 'name' => 'Iko'],
        ])->wait();

        $query = new TemplateRenderQuery(
            ['kind' => 'inlineDocumentTemplate', 'inline' => '{{ doc.breed }} called {{ doc.name }}'],
            ['kind' => 'indexDocument', 'indexUid' => $index->getUid(), 'id' => '1'],
        );

        $response = $this->client->renderTemplate($query);

        self::assertSame('{{ doc.breed }} called {{ doc.name }}', $response->getTemplate());
        self::assertSame('Jack Russell called Iko', $response->getRendered());
    }

    public function testCanRenderInlineFragment(): void
    {
        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $http->patch('/experimental-features', ['multimodal' => true]);

        try {
            $fragment = [
                'text' => '{{ doc.breed }} called {{ doc.name }}',
            ];
            $query = new TemplateRenderQuery(
                ['kind' => 'inlineFragment', 'inline' => $fragment],
                ['kind' => 'inlineDocument', 'inline' => ['breed' => 'Jack Russell', 'name' => 'Iko']],
            );

            $response = $this->client->renderTemplate($query);

            self::assertSame($fragment, $response->getTemplate());
            self::assertSame(['text' => 'Jack Russell called Iko'], $response->getRendered());
        } finally {
            $http->patch('/experimental-features', ['multimodal' => false]);
        }
    }
}
