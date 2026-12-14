<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints\Delegates;

use Meilisearch\Contracts\IndexesQuery;
use Meilisearch\Contracts\IndexesResults;
use Meilisearch\Contracts\Task;
use Meilisearch\Endpoints\Index;
use Meilisearch\Endpoints\Indexes;

trait HandlesIndex
{
    protected Indexes $index;

    public function getIndexes(?IndexesQuery $options = null): IndexesResults
    {
        return $this->index->all($options);
    }

    /**
     * Fetches index metadata from Meilisearch immediately.
     *
     * @param non-empty-string $uid
     *
     * @return array{
     *     uid: non-empty-string,
     *     primaryKey: string|null,
     *     createdAt: non-empty-string,
     *     updatedAt: non-empty-string
     * }
     */
    public function getRawIndex(string $uid): array
    {
        return $this->index($uid)->fetchRawInfo();
    }

    /**
     * Returns an Index without sending a request or checking that the index exists.
     * You can use it before the index is created. Reading metadata such as
     * `getPrimaryKey()` fetches it from Meilisearch on first access.
     *
     * @param non-empty-string $uid
     */
    public function index(string $uid): Index
    {
        return new Index($this->http, $uid);
    }

    /**
     * Alias of `index()`. Use `getRawIndex()` to fetch metadata immediately.
     *
     * @param non-empty-string $uid
     */
    public function getIndex(string $uid): Index
    {
        return $this->index($uid);
    }

    /**
     * Enqueues index deletion and returns a task to track its progress.
     *
     * @param non-empty-string $uid
     */
    public function deleteIndex(string $uid): Task
    {
        return $this->index($uid)->delete();
    }

    /**
     * Enqueues index creation. If the next operation requires the index to exist,
     * wait for the task and check that it succeeded:
     *
     * ```php
     * $task = $client->createIndex('movies')->wait();
     * if (\Meilisearch\Contracts\TaskStatus::Succeeded !== $task->getStatus()) {
     *     throw new \RuntimeException('Index creation did not succeed.');
     * }
     * ```
     *
     * @param non-empty-string $uid
     * @param array{
     *     primaryKey?: string|null
     * } $options
     */
    public function createIndex(string $uid, array $options = []): Task
    {
        return $this->index->create($uid, $options);
    }

    /**
     * Passing `uid` in $options renames the index (since Meilisearch v1.18.0). The rename is
     * applied asynchronously: once the task has succeeded, use `$client->index($newUid)` to
     * work with the renamed index, as Index instances created for the old uid keep it.
     *
     * @param non-empty-string $uid
     * @param array{
     *     primaryKey?: string|null,
     *     uid?: non-empty-string
     * } $options
     */
    public function updateIndex(string $uid, array $options = []): Task
    {
        return $this->index($uid)->update($options);
    }

    /**
     * @param non-empty-string $uid
     */
    public function compactIndex(string $uid): Task
    {
        return $this->index($uid)->compact();
    }
}
