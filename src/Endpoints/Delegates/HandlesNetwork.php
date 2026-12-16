<?php

declare(strict_types=1);

namespace Meilisearch\Endpoints\Delegates;

use Meilisearch\Contracts\NetworkResults;
use Meilisearch\Contracts\Task;
use Meilisearch\Endpoints\Network;

/**
 * @phpstan-import-type RemoteConfig from NetworkResults
 * @phpstan-import-type ShardConfig from \Meilisearch\Endpoints\Network
 */
trait HandlesNetwork
{
    protected Network $network;

    public function getNetwork(): NetworkResults
    {
        return $this->network->get();
    }

    /**
     * Initialize a network with the current instance as leader.
     *
     * @param array{
     *     self: non-empty-string,
     *     leader: non-empty-string,
     *     remotes: array<non-empty-string, RemoteConfig>,
     *     shards: array<non-empty-string, ShardConfig>,
     * } $options
     */
    public function initializeNetwork(array $options): Task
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
    public function addRemote(string $name, array $remote): Task|NetworkResults
    {
        return $this->network->addRemote($name, $remote);
    }

    /**
     * Remove a remote from the network.
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string $name
     */
    public function removeRemote(string $name): Task|NetworkResults
    {
        return $this->network->removeRemote($name);
    }

    /**
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function addRemotesToShard(string $shardName, array $remoteNames): Task|NetworkResults
    {
        return $this->network->addRemotesToShard($shardName, $remoteNames);
    }

    /**
     * Returns a task when the network has a leader, and the updated network otherwise.
     *
     * @param non-empty-string       $shardName
     * @param list<non-empty-string> $remoteNames
     */
    public function removeRemotesFromShard(string $shardName, array $remoteNames): Task|NetworkResults
    {
        return $this->network->removeRemotesFromShard($shardName, $remoteNames);
    }
}
