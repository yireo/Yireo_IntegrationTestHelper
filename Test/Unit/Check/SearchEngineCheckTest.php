<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Check;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Check\SearchEngineCheck;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;

class SearchEngineCheckTest extends TestCase
{
    private array $history = [];

    public function testReturnsTrueForStatus200(): void
    {
        $this->assertTrue($this->getSearchEngineCheck([], new Response(200))->checkSearchEngineConnection());
    }

    public function testReturnsFalseForOtherStatus(): void
    {
        $searchEngineCheck = $this->getSearchEngineCheck([], new Response(204));
        $this->assertFalse($searchEngineCheck->checkSearchEngineConnection());
    }

    public function testReturnsFalseForHttpErrors(): void
    {
        $searchEngineCheck = $this->getSearchEngineCheck([], new Response(503));
        $this->assertFalse($searchEngineCheck->checkSearchEngineConnection());
    }

    public function testReturnsFalseForConnectionErrors(): void
    {
        $exception = new ConnectException('Connection refused', new Request('GET', 'http://localhost:9200'));
        $this->assertFalse($this->getSearchEngineCheck([], $exception)->checkSearchEngineConnection());
    }

    public function testUsesDefaultHostAndPort(): void
    {
        $this->getSearchEngineCheck([], new Response(200))->checkSearchEngineConnection();
        $this->assertRequestedUrl('http://localhost:9200');
    }

    public function testUsesElasticsearchSettings(): void
    {
        $config = [
            'search-engine' => 'elasticsearch7',
            'elasticsearch-host' => 'elasticsearch',
            'elasticsearch-port' => '9201',
            'opensearch-host' => 'opensearch',
        ];

        $this->getSearchEngineCheck($config, new Response(200))->checkSearchEngineConnection();
        $this->assertRequestedUrl('http://elasticsearch:9201');
    }

    public function testUsesOpenSearchSettings(): void
    {
        $config = [
            'search-engine' => 'opensearch',
            'elasticsearch-host' => 'elasticsearch',
            'opensearch-host' => 'opensearch',
            'opensearch-port' => 9202,
        ];

        $this->getSearchEngineCheck($config, new Response(200))->checkSearchEngineConnection();
        $this->assertRequestedUrl('http://opensearch:9202');
    }

    public function testKeepsExistingScheme(): void
    {
        $config = ['elasticsearch-host' => 'https://elasticsearch', 'elasticsearch-port' => '9200'];

        $this->getSearchEngineCheck($config, new Response(200))->checkSearchEngineConnection();
        $this->assertRequestedUrl('https://elasticsearch:9200');
    }

    private function assertRequestedUrl(string $expectedUrl): void
    {
        $this->assertCount(1, $this->history);
        $this->assertSame($expectedUrl, rtrim((string)$this->history[0]['request']->getUri(), '/'));
    }

    private function getSearchEngineCheck(array $config, mixed $response): SearchEngineCheck
    {
        $this->history = [];
        $handlerStack = HandlerStack::create(new MockHandler([$response]));
        $handlerStack->push(Middleware::history($this->history));

        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValues')->willReturn($config);

        return new SearchEngineCheck($currentInstallConfig, new Client(['handler' => $handlerStack]));
    }
}
