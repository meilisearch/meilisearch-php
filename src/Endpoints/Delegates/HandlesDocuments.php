<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints\Delegates;

use Meilisearch\Contracts\DocumentsQuery;
use Meilisearch\Contracts\DocumentsResults;
use Meilisearch\Contracts\Task;
use Meilisearch\Exceptions\ApiException;
use Meilisearch\Exceptions\InvalidResponseBodyException;

use function Meilisearch\partial;
use function Meilisearch\waitForTask;

trait HandlesDocuments
{
    /**
     * @param non-empty-string|int        $documentId
     * @param list<non-empty-string>|null $fields
     *
     * @return array<string, mixed>
     */
    public function getDocument(string|int $documentId, ?array $fields = null, bool $retrieveVectors = false): array
    {
        $query = [];
        if (isset($fields)) {
            $query['fields'] = implode(',', $fields);
        }
        if ($retrieveVectors) {
            $query['retrieveVectors'] = true;
        }

        return $this->http->get(self::PATH.'/'.$this->uid.'/documents/'.$documentId, $query);
    }

    public function getDocuments(?DocumentsQuery $options = null): DocumentsResults
    {
        try {
            $options = $options ?? new DocumentsQuery();
            $query = $options->toArray();

            if ($options->hasFilter()) {
                $response = $this->http->post(self::PATH.'/'.$this->uid.'/documents/fetch', $query);
            } else {
                $response = $this->http->get(self::PATH.'/'.$this->uid.'/documents', $query);
            }

            return new DocumentsResults($response);
        } catch (\Exception $e) {
            throw ApiException::rethrowWithHint($e, __FUNCTION__);
        }
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/add-or-replace-documents
     */
    public function addDocuments(array $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)]), partial(waitForTask(...), $this->http));
    }

    public function addDocumentsJson(string $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'application/json'), partial(waitForTask(...), $this->http));
    }

    public function addDocumentsCsv(string $documents, ?string $primaryKey = null, ?string $delimiter = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, 'csvDelimiter' => $delimiter, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'text/csv'), partial(waitForTask(...), $this->http));
    }

    public function addDocumentsNdjson(string $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'application/x-ndjson'), partial(waitForTask(...), $this->http));
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return list<Task>
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/add-or-replace-documents
     */
    public function addDocumentsInBatches(array $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batch($documents, $batchSize) as $batch) {
            $promises[] = $this->addDocuments($batch, $primaryKey, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * @return list<Task>
     */
    public function addDocumentsCsvInBatches(string $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $delimiter = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batchCsvString($documents, $batchSize) as $batch) {
            $promises[] = $this->addDocumentsCsv($batch, $primaryKey, $delimiter, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * @return list<Task>
     */
    public function addDocumentsNdjsonInBatches(string $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batchNdjsonString($documents, $batchSize) as $batch) {
            $promises[] = $this->addDocumentsNdjson($batch, $primaryKey, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/add-or-update-documents
     */
    public function updateDocuments(array $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->put(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)]), partial(waitForTask(...), $this->http));
    }

    public function updateDocumentsJson(string $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->put(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'application/json'), partial(waitForTask(...), $this->http));
    }

    public function updateDocumentsCsv(string $documents, ?string $primaryKey = null, ?string $delimiter = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->put(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, 'csvDelimiter' => $delimiter, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'text/csv'), partial(waitForTask(...), $this->http));
    }

    public function updateDocumentsNdjson(string $documents, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): Task
    {
        return Task::fromArray($this->http->put(self::PATH.'/'.$this->uid.'/documents', $documents, ['primaryKey' => $primaryKey, ...self::customMetadataQuery($customMetadata), ...self::skipCreationQuery($skipCreation)], 'application/x-ndjson'), partial(waitForTask(...), $this->http));
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return list<Task>
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/add-or-update-documents
     */
    public function updateDocumentsInBatches(array $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batch($documents, $batchSize) as $batch) {
            $promises[] = $this->updateDocuments($batch, $primaryKey, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * @return list<Task>
     */
    public function updateDocumentsCsvInBatches(string $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $delimiter = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batchCsvString($documents, $batchSize) as $batch) {
            $promises[] = $this->updateDocumentsCsv($batch, $primaryKey, $delimiter, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * @return list<Task>
     */
    public function updateDocumentsNdjsonInBatches(string $documents, int $batchSize = 1000, ?string $primaryKey = null, ?string $customMetadata = null, ?bool $skipCreation = null): array
    {
        $promises = [];

        foreach (self::batchNdjsonString($documents, $batchSize) as $batch) {
            $promises[] = $this->updateDocumentsNdjson($batch, $primaryKey, $customMetadata, $skipCreation);
        }

        return $promises;
    }

    /**
     * This is an EXPERIMENTAL feature, which may break without a major version.
     * It's available after Meilisearch v1.10.
     *
     * More info about the feature: https://github.com/orgs/meilisearch/discussions/762
     * More info about experimental features in general: https://www.meilisearch.com/docs/reference/api/experimental_features
     *
     * @param non-empty-string                                                                                       $function
     * @param array{filter?: non-empty-string|list<non-empty-string>|null, context?: array<non-empty-string, mixed>} $options
     */
    public function updateDocumentsByFunction(string $function, array $options = [], ?string $customMetadata = null): Task
    {
        return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents/edit', array_merge(['function' => $function], $options), self::customMetadataQuery($customMetadata)), partial(waitForTask(...), $this->http));
    }

    public function deleteAllDocuments(?string $customMetadata = null): Task
    {
        return Task::fromArray($this->http->delete(self::PATH.'/'.$this->uid.'/documents', self::customMetadataQuery($customMetadata)), partial(waitForTask(...), $this->http));
    }

    public function deleteDocument(string|int $documentId, ?string $customMetadata = null): Task
    {
        return Task::fromArray($this->http->delete(self::PATH.'/'.$this->uid.'/documents/'.$documentId, self::customMetadataQuery($customMetadata)), partial(waitForTask(...), $this->http));
    }

    /**
     * @param list<non-empty-string|int> $documentIds
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/delete-documents-by-batch
     */
    public function deleteDocumentsByIds(array $documentIds, ?string $customMetadata = null): Task
    {
        try {
            return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents/delete-batch', $documentIds, self::customMetadataQuery($customMetadata)), partial(waitForTask(...), $this->http));
        } catch (InvalidResponseBodyException $e) {
            throw ApiException::rethrowWithHint($e, __FUNCTION__);
        }
    }

    /**
     * @param non-empty-string|list<non-empty-string|list<non-empty-string>> $filter
     *
     * @see https://www.meilisearch.com/docs/reference/api/documents/delete-documents-by-filter
     */
    public function deleteDocumentsByFilter(string|array $filter, ?string $customMetadata = null): Task
    {
        try {
            return Task::fromArray($this->http->post(self::PATH.'/'.$this->uid.'/documents/delete', ['filter' => $filter], self::customMetadataQuery($customMetadata)), partial(waitForTask(...), $this->http));
        } catch (InvalidResponseBodyException $e) {
            throw ApiException::rethrowWithHint($e, __FUNCTION__);
        }
    }

    /**
     * @return array{customMetadata?: string}
     */
    private static function customMetadataQuery(?string $customMetadata): array
    {
        return null !== $customMetadata ? ['customMetadata' => $customMetadata] : [];
    }

    /**
     * @return array{skipCreation?: bool}
     */
    private static function skipCreationQuery(?bool $skipCreation): array
    {
        return null !== $skipCreation ? ['skipCreation' => $skipCreation] : [];
    }

    private static function batchCsvString(string $documents, int $batchSize): \Generator
    {
        $parsedDocuments = preg_split("/\r\n|\n|\r/", trim($documents));
        $csvHeader = $parsedDocuments[0];
        array_shift($parsedDocuments);
        $batches = array_chunk($parsedDocuments, $batchSize);

        /** @var array<string> $batch */
        foreach ($batches as $batch) {
            array_unshift($batch, $csvHeader);
            $batch = implode("\n", $batch);

            yield $batch;
        }
    }

    private static function batchNdjsonString(string $documents, int $batchSize): \Generator
    {
        $parsedDocuments = preg_split("/\r\n|\n|\r/", trim($documents));
        $batches = array_chunk($parsedDocuments, $batchSize);

        /** @var array<string> $batch */
        foreach ($batches as $batch) {
            $batch = implode("\n", $batch);

            yield $batch;
        }
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return \Generator<int, list<array<string, mixed>>>
     */
    private static function batch(array $documents, int $batchSize): \Generator
    {
        $batches = array_chunk($documents, $batchSize);

        foreach ($batches as $batch) {
            yield $batch;
        }
    }
}
