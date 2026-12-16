<?php

declare(strict_types=1);

namespace Tests\Endpoints;

use Meilisearch\Contracts\NetworkResults;
use Meilisearch\Contracts\Task;
use Meilisearch\Contracts\TaskNetwork\RemoteTasksNetwork;
use Meilisearch\Contracts\TaskType;
use Meilisearch\Http\Client;
use Tests\TestCase;

final class NetworksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $http->patch('/experimental-features', ['network' => true]);
    }

    protected function tearDown(): void
    {
        // Reset the topology before parent::tearDown() deletes indexes. A leftover
        // network makes later tasks carry a network field and breaks unrelated tests.
        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $response = $http->patch('/network', [
            'self' => null,
            'leader' => null,
            'remotes' => null,
            'shards' => null,
        ]);

        if (\is_array($response) && isset($response['taskUid'])) {
            $this->client->getTask($response['taskUid'])->wait();
        }

        parent::tearDown();
    }

    public function testInitializeNetwork(): void
    {
        $apiKey = getenv('MEILISEARCH_API_KEY');
        $instanceName = 'ms-00';

        $options = [
            'self' => $instanceName,
            'leader' => $instanceName,
            'remotes' => [
                $instanceName => [
                    'url' => $this->host,
                    'searchApiKey' => $apiKey,
                    'writeApiKey' => $apiKey,
                ],
            ],
            'shards' => [
                's-a' => ['remotes' => [$instanceName]],
            ],
        ];

        $task = $this->client->initializeNetwork($options);
        self::assertSame(TaskType::NetworkTopologyChange, $task->getType());

        $finishedTask = $task->wait();
        self::assertTrue($finishedTask->isFinished());

        $network = $this->client->getNetwork();
        self::assertSame($instanceName, $network->getSelf());
        self::assertSame($instanceName, $network->getLeader());

        $remotes = $network->getRemotes();
        self::assertArrayHasKey($instanceName, $remotes);
        self::assertNotNull($remotes[$instanceName]);
        self::assertSame($this->host, $remotes[$instanceName]['url']);
        self::assertSame($apiKey, $remotes[$instanceName]['searchApiKey']);
        self::assertSame($apiKey, $remotes[$instanceName]['writeApiKey']);

        $shards = $network->getShards();
        self::assertArrayHasKey('s-a', $shards);
        self::assertEqualsCanonicalizing([$instanceName], $shards['s-a']['remotes']);
    }

    public function testAddAndRemoveRemotesOnShard(): void
    {
        $apiKey = getenv('MEILISEARCH_API_KEY');
        $leader = 'ms-00';

        $options = [
            'self' => $leader,
            'leader' => $leader,
            'remotes' => [
                $leader => [
                    'url' => $this->host,
                    'searchApiKey' => $apiKey,
                    'writeApiKey' => $apiKey,
                ],
            ],
            'shards' => [
                's-a' => ['remotes' => [$leader]],
            ],
        ];

        $task = $this->client->initializeNetwork($options);
        self::assertSame(TaskType::NetworkTopologyChange, $task->getType());
        $task->wait();

        $addTask = $this->client->addRemotesToShard('s-a', [$leader]);
        self::assertInstanceOf(Task::class, $addTask);
        self::assertSame(TaskType::NetworkTopologyChange, $addTask->getType());
        $addTask->wait();

        $afterAdd = $this->client->getNetwork();
        $shardsAfterAdd = $afterAdd->getShards();
        self::assertArrayHasKey('s-a', $shardsAfterAdd);
        self::assertEqualsCanonicalizing([$leader], $shardsAfterAdd['s-a']['remotes']);
    }

    public function testAddAndRemoveRemoteWithoutLeader(): void
    {
        $apiKey = getenv('MEILISEARCH_API_KEY');
        $remote = [
            'url' => $this->host,
            'searchApiKey' => $apiKey,
            'writeApiKey' => $apiKey,
        ];

        $network = $this->client->addRemote('ms-01', $remote);
        self::assertInstanceOf(NetworkResults::class, $network);
        self::assertArrayHasKey('ms-01', $network->getRemotes());

        $network = $this->client->removeRemote('ms-01');
        self::assertInstanceOf(NetworkResults::class, $network);
        self::assertArrayNotHasKey('ms-01', $network->getRemotes());
    }

    public function testTaskExposesRemoteTasksNetwork(): void
    {
        $apiKey = getenv('MEILISEARCH_API_KEY');
        $instanceName = 'ms-00';

        $this->client->initializeNetwork([
            'self' => $instanceName,
            'leader' => $instanceName,
            'remotes' => [
                $instanceName => [
                    'url' => $this->host,
                    'searchApiKey' => $apiKey,
                    'writeApiKey' => $apiKey,
                ],
            ],
            'shards' => [
                's-a' => ['remotes' => [$instanceName]],
            ],
        ])->wait();

        $task = $this->client->createIndex($this->safeIndexName())->wait();

        $network = $task->getNetwork();
        self::assertInstanceOf(RemoteTasksNetwork::class, $network);
        self::assertSame([], $network->remoteTasks);
        self::assertNotNull($network->networkVersion);
    }
}
