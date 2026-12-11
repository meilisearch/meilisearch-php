<?php

declare(strict_types=1);

namespace Meilisearch\Contracts;

final class UpdateKeyQuery
{
    private bool $hasName = false;

    /**
     * @var non-empty-string|null
     */
    private ?string $name = null;

    private bool $hasDescription = false;

    /**
     * @var non-empty-string|null
     */
    private ?string $description = null;

    /**
     * @param non-empty-string $keyOrUid the uid or key field of an existing API key
     */
    public function __construct(
        public readonly string $keyOrUid,
    ) {
    }

    /**
     * A field that is not set is left out of the request, and the engine keeps its current value.
     * Passing null removes the existing name.
     *
     * @param non-empty-string|null $name A new human-readable name for the API key. Use this to identify keys by
     *                                    purpose, such as "Production Search Key" or "CI/CD Indexing Key".
     *
     * @return $this
     */
    public function setName(?string $name): self
    {
        $this->name = $name;
        $this->hasName = true;

        return $this;
    }

    /**
     * A field that is not set is left out of the request, and the engine keeps its current value.
     * Passing null removes the existing description.
     *
     * @param non-empty-string|null $description A new description for the API key. Useful for documenting the purpose
     *                                           or usage of the key.
     *
     * @return $this
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        $this->hasDescription = true;

        return $this;
    }

    /**
     * Builds the PATCH body from the fields that were set, so an update of one field leaves the other untouched.
     *
     * @return array{
     *     name?: non-empty-string|null,
     *     description?: non-empty-string|null
     * }
     */
    public function toArray(): array
    {
        $payload = [];

        if ($this->hasName) {
            $payload['name'] = $this->name;
        }

        if ($this->hasDescription) {
            $payload['description'] = $this->description;
        }

        return $payload;
    }
}
