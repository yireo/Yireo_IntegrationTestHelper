<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Console;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Check\DbCheck;
use Yireo\IntegrationTestHelper\Check\RedisCheck;
use Yireo\IntegrationTestHelper\Check\SearchEngineCheck;
use Yireo\IntegrationTestHelper\Console\Command\CheckCommand;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;

class CheckCommandTest extends TestCase
{
    public function testExecute()
    {
        $config = [
            'db-host' => '127.0.0.1',
            'db-port' => '1',
            'db-user' => 'magento2',
            'db-password' => 'secret123',
            'db-name' => 'magento2_test',
            'elasticsearch-host' => '127.0.0.1',
            'elasticsearch-port' => '1',
            'cache-backend-redis-server' => '127.0.0.1',
            'cache-backend-redis-port' => '1',
        ];

        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValues')->willReturn($config);
        $currentInstallConfig->method('getValue')->willReturnCallback(fn(string $key) => $config[$key] ?? null);

        $objectManager = ObjectManager::getInstance();
        $arguments = ['currentInstallConfig' => $currentInstallConfig];
        $command = $objectManager->create(CheckCommand::class, [
            'currentInstallConfig' => $currentInstallConfig,
            'dbCheck' => $objectManager->create(DbCheck::class, $arguments),
            'searchEngineCheck' => $objectManager->create(SearchEngineCheck::class, $arguments),
            'redisCheck' => $objectManager->create(RedisCheck::class, $arguments),
        ]);

        $commandTester = new CommandTester($command);
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));

        $display = $commandTester->getDisplay();
        foreach (['TESTS_CLEANUP', 'TESTS_MAGENTO_MODE', 'DB host', 'DB name', 'ES host', 'Redis host'] as $row) {
            $this->assertStringContainsString($row, $display);
        }

        $this->assertStringContainsString('magento2_test', $display);
        $this->assertStringNotContainsString('secret123', $display);
        $this->assertMatchesRegularExpression('/DB reachable\s+\|\s+No/', $display);
        $this->assertMatchesRegularExpression('/ES reachable\s+\|\s+No/', $display);
        $this->assertMatchesRegularExpression('/Redis reachable\s+\|\s+No/', $display);
    }
}
