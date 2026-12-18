<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints\Delegates;

use Meilisearch\Contracts\TemplateRenderQuery;
use Meilisearch\Contracts\TemplateRenderResult;
use Meilisearch\Endpoints\Templates;

trait HandlesTemplates
{
    protected Templates $templates;

    /**
     * Render a document template or fragment with an optional input.
     *
     * This is an EXPERIMENTAL feature, which may break without a major version.
     *
     * @since Meilisearch v1.48.0
     * @see https://www.meilisearch.com/docs/reference/api/template/render-documents-with-post
     */
    public function renderTemplate(TemplateRenderQuery $query): TemplateRenderResult
    {
        return $this->templates->render($query);
    }
}
