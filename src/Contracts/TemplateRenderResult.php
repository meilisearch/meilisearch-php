<?php

declare(strict_types=1);

namespace Meilisearch\Contracts;

/**
 * Response body of `POST /render-template`.
 *
 * `template` and `rendered` are strings for document templates, or decoded JSON values
 * (such as associative arrays) for multimodal fragments. `rendered` is `null` when
 * `input` was omitted or `null` in the request.
 *
 * @phpstan-type RawTemplateRenderResult array{
 *     template: mixed,
 *     rendered: mixed
 * }
 */
class TemplateRenderResult
{
    private mixed $template;
    private mixed $rendered;

    /**
     * @param RawTemplateRenderResult $data
     */
    public function __construct(array $data)
    {
        $this->template = $data['template'];
        $this->rendered = $data['rendered'];
    }

    public function getTemplate(): mixed
    {
        return $this->template;
    }

    public function getRendered(): mixed
    {
        return $this->rendered;
    }
}
