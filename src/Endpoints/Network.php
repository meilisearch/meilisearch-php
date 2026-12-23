<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints;

use Meilisearch\Contracts\Endpoint;
use Meilisearch\Contracts\NetworkResults;

/**
 * @phpstan-import-type RemoteConfig from NetworkResults
 * @phpstan-import-type ShardConfig from NetworkResults
 */
class Network extends Endpoint
{
    protected const PATH = '/network';

    /**
     * @return array{
     *     self?: non-empty-string|null,
     *     leader?: non-empty-string|null,
     *     remotes?: array<non-empty-string, RemoteConfig>,
     *     shards?: array<non-empty-string, ShardConfig>
     * }
     */
    public function get(): array
    {
        return $this->http->get(self::PATH);
    }

    /**
     * @param array{
     *     self?: non-empty-string,
     *     remotes?: array<non-empty-string, RemoteConfig>
     * } $body
     *
     * @return array{
     *     self: non-empty-string,
     *     remotes: array<non-empty-string, RemoteConfig>
     * }
     */
    public function update(array $body): array
    {
        return $this->http->patch(self::PATH, $body);
    }

    /**
     * @param array{
     *     self: non-empty-string,
     *     leader: non-empty-string,
     *     remotes: array<non-empty-string, RemoteConfig>,
     *     shards: array<non-empty-string, ShardConfig>
     * } $options
     */
    public function initialize(array $options): array
    {
        return $this->http->patch(self::PATH, [
            'self' => $options['self'],
            'leader' => $options['leader'],
            'remotes' => $options['remotes'],
            'shards' => $options['shards'],
        ]);
    }

    /**
     * @param non-empty-string $name
     * @param RemoteConfig     $remote
     */
    public function addRemote(string $name, array $remote): array
    {
        return $this->http->patch(self::PATH, ['remotes' => [$name => $remote]]);
    }

    /**
     * @param non-empty-string $name
     */
    public function removeRemote(string $name): array
    {
        return $this->http->patch(self::PATH, ['remotes' => [$name => null]]);
    }

    /**
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function addRemotesToShard(string $shardName, array $remoteNames): array
    {
        return $this->http->patch(self::PATH, ['shards' => [$shardName => ['addRemotes' => $remoteNames]]]);
    }

    /**
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function removeRemotesFromShard(string $shardName, array $remoteNames): array
    {
        return $this->http->patch(self::PATH, ['shards' => [$shardName => ['removeRemotes' => $remoteNames]]]);
    }
}
