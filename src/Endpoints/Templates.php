<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints;

use Meilisearch\Contracts\Endpoint;
use Meilisearch\Contracts\TemplateRenderQuery;
use Meilisearch\Contracts\TemplateRenderResult;

/**
 * @phpstan-import-type RawTemplateRenderResult from TemplateRenderResult
 */
final class Templates extends Endpoint
{
    protected const PATH = '/render-template';

    /**
     * Render a document template or fragment with an optional input.
     *
     * This is an EXPERIMENTAL feature, which may break without a major version.
     *
     * @since Meilisearch v1.48.0
     * @see https://www.meilisearch.com/docs/reference/api/template/render-documents-with-post
     */
    public function render(TemplateRenderQuery $query): TemplateRenderResult
    {
        /** @var RawTemplateRenderResult $response */
        $response = $this->http->post(self::PATH, $query->toArray());

        return new TemplateRenderResult($response);
    }
}
