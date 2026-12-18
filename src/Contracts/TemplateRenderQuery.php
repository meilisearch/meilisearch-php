<?php

declare(strict_types=1);

namespace Meilisearch\Contracts;

/**
 * Request body of `POST /render-template`.
 *
 * @phpstan-type RawTemplateRenderTarget array{
 *     kind: 'inlineDocumentTemplate',
 *     inline: string,
 *     documentTemplateMaxBytes?: positive-int
 * }|array{
 *     kind: 'documentTemplate',
 *     indexUid: non-empty-string,
 *     embedder: non-empty-string,
 *     documentTemplateMaxBytes?: positive-int
 * }|array{
 *     kind: 'chatDocumentTemplate',
 *     indexUid: non-empty-string,
 *     documentTemplateMaxBytes?: positive-int
 * }|array{
 *     kind: 'indexingFragment'|'searchFragment',
 *     indexUid: non-empty-string,
 *     embedder: non-empty-string,
 *     fragment: non-empty-string
 * }|array{
 *     kind: 'inlineFragment',
 *     inline: mixed
 * }
 * @phpstan-type RawTemplateRenderInput array{
 *     kind: 'inlineDocument'|'inlineSearch',
 *     inline: array<string, mixed>
 * }|array{
 *     kind: 'indexDocument',
 *     indexUid: non-empty-string,
 *     id: string|int
 * }
 * @phpstan-type RawTemplateRenderQuery array{
 *     template: RawTemplateRenderTarget,
 *     input?: RawTemplateRenderInput|null
 * }
 */
class TemplateRenderQuery
{
    /**
     * @var RawTemplateRenderTarget
     */
    private array $template;

    /**
     * @var RawTemplateRenderInput|null
     */
    private ?array $input = null;

    private bool $inputSet = false;

    /**
     * @param RawTemplateRenderTarget     $template
     * @param RawTemplateRenderInput|null $input
     */
    public function __construct(array $template, ?array $input = null)
    {
        $this->template = $template;

        if (\func_num_args() >= 2) {
            $this->input = $input;
            $this->inputSet = true;
        }
    }

    /**
     * Set the template or fragment to render.
     *
     * @param RawTemplateRenderTarget $template
     *
     * @return $this
     */
    public function setTemplate(array $template): self
    {
        $this->template = $template;

        return $this;
    }

    /**
     * Set the input document or search query for template rendering.
     *
     * Pass null to explicitly send null input (API returns rendered: null).
     * Omit this call entirely to not include input in the request.
     *
     * @param RawTemplateRenderInput|null $input
     *
     * @return $this
     */
    public function setInput(?array $input): self
    {
        $this->input = $input;
        $this->inputSet = true;

        return $this;
    }

    /**
     * @return RawTemplateRenderQuery
     */
    public function toArray(): array
    {
        $result = [
            'template' => $this->template,
        ];

        if ($this->inputSet) {
            $result['input'] = $this->input;
        }

        return $result;
    }
}
