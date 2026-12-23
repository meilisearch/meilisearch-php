<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints\Delegates;

use Meilisearch\Contracts\NetworkResults;
use Meilisearch\Endpoints\Network;

/**
 * @phpstan-import-type RemoteConfig from NetworkResults
 * @phpstan-import-type ShardConfig from NetworkResults
 */
trait HandlesNetwork
{
    protected Network $network;

    public function getNetwork(): NetworkResults
    {
        $response = $this->network->get();

        return new NetworkResults($response);
    }

    /**
     * Only for a network without a leader. With a leader, Meilisearch returns a task instead of the network.
     * Use initializeNetwork() to set a leader.
     *
     * @param array{
     *     self?: non-empty-string,
     *     remotes?: array<non-empty-string, RemoteConfig>
     * } $network
     */
    public function updateNetwork(array $network): NetworkResults
    {
        $response = $this->network->update($network);

        return new NetworkResults($response);
    }

    /**
     * Initialize a network with a leader. Returns a task.
     *
     * @param array{
     *     self: non-empty-string,
     *     leader: non-empty-string,
     *     remotes: array<non-empty-string, RemoteConfig>,
     *     shards: array<non-empty-string, ShardConfig>
     * } $options
     */
    public function initializeNetwork(array $options): array
    {
        return $this->network->initialize($options);
    }

    /**
     * Add a remote to the network.
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string $name
     * @param RemoteConfig     $remote
     */
    public function addRemote(string $name, array $remote): array
    {
        return $this->network->addRemote($name, $remote);
    }

    /**
     * Remove a remote from the network.
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string $name
     */
    public function removeRemote(string $name): array
    {
        return $this->network->removeRemote($name);
    }

    /**
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function addRemotesToShard(string $shardName, array $remoteNames): array
    {
        return $this->network->addRemotesToShard($shardName, $remoteNames);
    }

    /**
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function removeRemotesFromShard(string $shardName, array $remoteNames): array
    {
        return $this->network->removeRemotesFromShard($shardName, $remoteNames);
    }
}
