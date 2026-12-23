<?php

declare(strict_types=1);

namespace Tests\Endpoints;

use Meilisearch\Contracts\NetworkResults;
use Meilisearch\Http\Client;
use Tests\TestCase;

/**
 * @phpstan-import-type RemoteConfig from NetworkResults
 */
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
        // Reset the topology before parent::tearDown() deletes the indexes, so that
        // a leftover network doesn't change the tasks of other tests.
        $http = new Client($this->host, getenv('MEILISEARCH_API_KEY'));
        $response = $http->patch('/network', [
            'self' => null,
            'leader' => null,
            'remotes' => null,
            'shards' => null,
        ]);

        if (isset($response['taskUid'])) {
            $this->client->waitForTask($response['taskUid']);
        }

        parent::tearDown();
    }

    public function testUpdateNetworks(): void
    {
        $networks = [
            'self' => 'ms-00',
            'remotes' => [
                'ms-00' => [
                    'url' => 'http://INSTANCE_URL',
                    'searchApiKey' => 'INSTANCE_API_KEY',
                    'writeApiKey' => 'INSTANCE_WRITE_API_KEY',
                ],
                'ms-01' => [
                    'url' => 'http://ANOTHER_INSTANCE_URL',
                    'searchApiKey' => 'ANOTHER_INSTANCE_API_KEY',
                    'writeApiKey' => 'ANOTHER_INSTANCE_WRITE_API_KEY',
                ],
            ],
        ];

        $updateResp = $this->client->updateNetwork($networks);
        $this->assertNetworkResponse($networks, $updateResp);

        $getResp = $this->client->getNetwork();
        $this->assertNetworkResponse($networks, $getResp);
    }

    public function testInitializeNetwork(): void
    {
        $this->initializeNetworkWithLeader();

        $network = $this->client->getNetwork();
        self::assertSame('ms-00', $network->getSelf());
        self::assertSame('ms-00', $network->getLeader());
        self::assertSame($this->host, $network->getRemotes()['ms-00']['url']);
        self::assertSame(['ms-00'], $network->getShards()['s-a']['remotes']);
    }

    public function testAddAndRemoveRemotesOnShard(): void
    {
        $this->initializeNetworkWithLeader();

        $this->waitForTopologyChange($this->client->removeRemotesFromShard('s-b', ['ms-00']));
        self::assertNotContains('ms-00', $this->client->getNetwork()->getShards()['s-b']['remotes'] ?? []);

        $this->waitForTopologyChange($this->client->addRemotesToShard('s-b', ['ms-00']));
        self::assertSame(['ms-00'], $this->client->getNetwork()->getShards()['s-b']['remotes']);
    }

    public function testUpdateRemotesAndShardsWithoutLeader(): void
    {
        $response = $this->client->addRemote('ms-01', $this->remoteConfig());
        self::assertArrayNotHasKey('taskUid', $response);
        $this->client->addRemote('ms-02', $this->remoteConfig());

        $network = $this->client->getNetwork();
        self::assertNull($network->getLeader());
        self::assertEqualsCanonicalizing(['ms-01', 'ms-02'], array_keys($network->getRemotes()));

        $this->client->addRemotesToShard('s-a', ['ms-01']);
        $this->client->addRemotesToShard('s-a', ['ms-02']);
        self::assertEqualsCanonicalizing(['ms-01', 'ms-02'], $this->client->getNetwork()->getShards()['s-a']['remotes']);

        $this->client->removeRemotesFromShard('s-a', ['ms-01']);
        self::assertSame(['ms-02'], $this->client->getNetwork()->getShards()['s-a']['remotes']);

        $this->client->removeRemote('ms-01');
        self::assertSame(['ms-02'], array_keys($this->client->getNetwork()->getRemotes()));
    }

    /**
     * @return RemoteConfig
     */
    private function remoteConfig(): array
    {
        $apiKey = getenv('MEILISEARCH_API_KEY');

        return [
            'url' => $this->host,
            'searchApiKey' => $apiKey,
            'writeApiKey' => $apiKey,
        ];
    }

    private function initializeNetworkWithLeader(): void
    {
        $this->waitForTopologyChange($this->client->initializeNetwork([
            'self' => 'ms-00',
            'leader' => 'ms-00',
            'remotes' => ['ms-00' => $this->remoteConfig()],
            'shards' => [
                's-a' => ['remotes' => ['ms-00']],
                // A second shard, because Meilisearch rejects a network where no shard has a remote.
                's-b' => ['remotes' => ['ms-00']],
            ],
        ]));
    }

    private function waitForTopologyChange(array $response): void
    {
        $task = $this->client->waitForTask($response['taskUid']);

        self::assertSame('networkTopologyChange', $task['type']);
        self::assertSame('succeeded', $task['status']);
    }

    private function assertNetworkResponse(array $expected, NetworkResults $response): void
    {
        self::assertSame($expected['self'], $response->getSelf());
        $respRemotes = $response->getRemotes();
        foreach ($expected['remotes'] as $key => $remote) {
            self::assertArrayHasKey($key, $respRemotes);
            self::assertSame($remote['url'], $respRemotes[$key]['url']);
            self::assertSame($remote['searchApiKey'], $respRemotes[$key]['searchApiKey']);
            self::assertSame($remote['writeApiKey'], $respRemotes[$key]['writeApiKey']);
        }
    }
}
