<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities;

use Magento\TestFramework\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Utilities\DefaultInstallConfig;
use Yireo\IntegrationTestHelper\Utilities\DisableModules;
use Yireo\IntegrationTestHelper\Utilities\InstallConfig;

class InstallConfigTest extends TestCase
{
    use LoadTestFrameworkBootstrap;

    protected function setUp(): void
    {
        $this->loadTestFrameworkBootstrap();
        if (!class_exists(Bootstrap::class)) {
            $this->markTestSkipped('Magento integration test framework is not available');
        }
    }

    public function testGetReturnsDefaultsWhenNothingIsAdded(): void
    {
        $this->assertSame((new DefaultInstallConfig())->getValues(), (new InstallConfig())->get());
    }

    public function testConstructorValuesOverrideDefaults(): void
    {
        $values = (new InstallConfig(['db-host' => 'mysql', 'foo' => 'bar']))->get();
        $this->assertSame('mysql', $values['db-host']);
        $this->assertSame('bar', $values['foo']);
        $this->assertSame('root', $values['db-user']);
    }

    public function testAddDb(): void
    {
        $values = (new InstallConfig())->addDb('mysql', 'user', 'secret', 'database', 'prefix_')->get();
        $this->assertSame('mysql', $values['db-host']);
        $this->assertSame('user', $values['db-user']);
        $this->assertSame('secret', $values['db-password']);
        $this->assertSame('database', $values['db-name']);
        $this->assertSame('prefix_', $values['db-prefix']);
        $this->assertArrayHasKey('skip-db-validation', $values);
        $this->assertNull($values['skip-db-validation']);
    }

    public function testAddDbDefaults(): void
    {
        $values = (new InstallConfig())->addDb()->get();
        $this->assertSame('localhost', $values['db-host']);
        $this->assertSame('magento2', $values['db-name']);
    }

    public function testAddSearchEngineWithOpenSearch(): void
    {
        $values = (new InstallConfig())->addSearchEngine('opensearch', 'opensearch', 9201)->get();
        $this->assertSame('opensearch', $values['search-engine']);
        $this->assertSame('opensearch', $values['opensearch-host']);
        $this->assertSame(9201, $values['opensearch-port']);
        $this->assertSame('localhost', $values['elasticsearch-host']);
    }

    public function testAddSearchEngineWithElasticsearch(): void
    {
        $values = (new InstallConfig())->addSearchEngine('elasticsearch8', 'es', '9202')->get();
        $this->assertSame('elasticsearch8', $values['search-engine']);
        $this->assertSame('es', $values['elasticsearch-host']);
        $this->assertSame('9202', $values['elasticsearch-port']);
        $this->assertArrayNotHasKey('opensearch-host', $values);
    }

    public function testAddElasticSearchDelegatesToAddSearchEngine(): void
    {
        $this->assertSame(
            (new InstallConfig())->addSearchEngine('elasticsearch7', 'es', '9200')->get(),
            (new InstallConfig())->addElasticSearch('elasticsearch7', 'es', '9200')->get()
        );
    }

    public function testAddRedis(): void
    {
        $values = (new InstallConfig())->addRedis('redis', '6380', 3)->get();
        $this->assertSame('redis', $values['cache-backend']);
        $this->assertSame('redis', $values['cache-backend-redis-server']);
        $this->assertSame('6380', $values['cache-backend-redis-port']);
        $this->assertSame(3, $values['cache-backend-redis-db']);
        $this->assertSame('redis', $values['page-cache']);
        $this->assertSame('redis', $values['page-cache-redis-server']);
        $this->assertSame(4, $values['page-cache-redis-db']);
        $this->assertSame('redis', $values['session-save']);
        $this->assertSame('redis', $values['session-save-redis-host']);
        $this->assertSame('6380', $values['session-save-redis-port']);
        $this->assertSame(5, $values['session-save-redis-db']);
        $this->assertSame(20, $values['session-save-redis-max-concurrency']);
    }

    public function testSetDisableModulesAddsDisableModulesString(): void
    {
        $disableModules = $this->createMock(DisableModules::class);
        $disableModules->method('toString')->willReturn('Foo_Bar,Foo_Baz');

        $values = (new InstallConfig())->setDisableModules($disableModules)->get();
        $this->assertSame('Foo_Bar,Foo_Baz', $values['disable-modules']);
    }

    public function testGetWithoutDisableModulesHasNoDisableModulesKey(): void
    {
        $this->assertArrayNotHasKey('disable-modules', (new InstallConfig())->get());
    }
}
