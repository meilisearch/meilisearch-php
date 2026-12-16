<?php

declare(strict_types=1);

namespace Meilisearch\Contracts\Index;

use Meilisearch\Contracts\Data;
use Meilisearch\Contracts\ReadOnlyArrayAccess;

/**
 * @phpstan-type RawWordPosition array{enabled?: bool|null}
 *
 * @since Meilisearch v1.58.0
 */
class WordPosition extends Data implements \ArrayAccess, \JsonSerializable
{
    use ReadOnlyArrayAccess;

    /**
     * @param RawWordPosition $data
     */
    public function __construct(array $data = [])
    {
        parent::__construct($data);
    }

    public function isEnabled(): ?bool
    {
        /** @var bool|null $enabled */
        $enabled = $this->data['enabled'] ?? null;

        return $enabled;
    }

    /**
     * @return RawWordPosition
     */
    public function toArray(): array
    {
        /** @var RawWordPosition $data */
        $data = $this->getIterator()->getArrayCopy();

        return $data;
    }

    public function jsonSerialize(): object
    {
        return (object) $this->getIterator()->getArrayCopy();
    }
}
