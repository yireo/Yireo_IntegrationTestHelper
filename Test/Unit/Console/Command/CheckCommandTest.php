<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Check\DbCheck;
use Yireo\IntegrationTestHelper\Check\RedisCheck;
use Yireo\IntegrationTestHelper\Check\SearchEngineCheck;
use Yireo\IntegrationTestHelper\Console\Command\CheckCommand;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\ConstantNotFound;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\FileNotFound;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;
use Yireo\IntegrationTestHelper\Utilities\IntegrationTesting\PhpUnitFile\Constant;

class CheckCommandTest extends TestCase
{
    private const INSTALL_CONFIG = [
        'db-host' => 'mysql',
        'db-user' => 'magento2',
        'db-password' => 'secret123',
        'db-name' => 'magento2_test',
        'elasticsearch-host' => 'elasticsearch',
        'elasticsearch-port' => '9200',
        'cache-backend-redis-server' => 'redis',
        'cache-backend-redis-port' => '6379',
    ];

    public function testName(): void
    {
        $this->assertSame('integration_tests:check', $this->getCommand()->getName());
    }

    public function testOutputShowsAllSettings(): void
    {
        $commandTester = new CommandTester($this->getCommand());
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));

        $display = $commandTester->getDisplay();
        foreach (['TESTS_CLEANUP', 'TESTS_MAGENTO_MODE', 'developer', 'mysql', 'magento2', 'magento2_test',
                     'elasticsearch', '9200', 'redis', '6379'] as $value) {
            $this->assertStringContainsString($value, $display);
        }

        $this->assertMatchesRegularExpression('/DB reachable\s+\|\s+Yes/', $display);
        $this->assertMatchesRegularExpression('/ES reachable\s+\|\s+No/', $display);
        $this->assertMatchesRegularExpression('/Redis reachable\s+\|\s+Yes/', $display);
    }

    public function testPasswordIsMaskedByDefault(): void
    {
        $commandTester = new CommandTester($this->getCommand());
        $commandTester->execute([]);

        $this->assertStringNotContainsString('secret123', $commandTester->getDisplay());
        $this->assertStringContainsString('********', $commandTester->getDisplay());
    }

    public function testPasswordIsShownWithShowSecrets(): void
    {
        $commandTester = new CommandTester($this->getCommand());
        $commandTester->execute(['--show-secrets' => true]);

        $this->assertStringContainsString('secret123', $commandTester->getDisplay());
    }

    public function testEmptyPasswordIsShownAsEmpty(): void
    {
        $commandTester = new CommandTester($this->getCommand(['db-password' => ''] + self::INSTALL_CONFIG));
        $commandTester->execute([]);

        $this->assertMatchesRegularExpression('/DB password\s+\|\s+\(empty\)/', $commandTester->getDisplay());
    }

    public function testMissingFilesAreReportedInsteadOfThrown(): void
    {
        $constant = $this->createMock(Constant::class);
        $constant->method('getValue')->willReturnCallback(function (string $name) {
            if ($name === 'TESTS_CLEANUP') {
                throw new FileNotFound('phpunit.xml not found');
            }

            throw new ConstantNotFound('Unable to find constant');
        });

        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValue')
            ->willThrowException(new RuntimeException('Install configuration not found'));

        $dbCheck = $this->createMock(DbCheck::class);
        $dbCheck->method('checkDbConnection')
            ->willThrowException(new RuntimeException('Install configuration not found'));

        $command = new CheckCommand(
            $constant,
            $currentInstallConfig,
            $dbCheck,
            $this->createMock(SearchEngineCheck::class),
            $this->createMock(RedisCheck::class)
        );

        $commandTester = new CommandTester($command);
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));

        $display = $commandTester->getDisplay();
        $this->assertStringContainsString('(not found: phpunit.xml not found)', $display);
        $this->assertStringContainsString('(not found: Unable to find constant)', $display);
        $this->assertStringContainsString('(not found: Install configuration not found)', $display);
        $this->assertMatchesRegularExpression('/DB reachable\s+\|\s+No/', $display);
    }

    private function getCommand(array $installConfig = self::INSTALL_CONFIG): CheckCommand
    {
        $constant = $this->createMock(Constant::class);
        $constant->method('getValue')->willReturnMap([
            ['TESTS_CLEANUP', 'enabled'],
            ['TESTS_MAGENTO_MODE', 'developer'],
        ]);

        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValue')
            ->willReturnCallback(fn(string $key) => $installConfig[$key] ?? null);

        $dbCheck = $this->createMock(DbCheck::class);
        $dbCheck->method('checkDbConnection')->willReturn(true);
        $searchEngineCheck = $this->createMock(SearchEngineCheck::class);
        $searchEngineCheck->method('checkSearchEngineConnection')->willReturn(false);
        $redisCheck = $this->createMock(RedisCheck::class);
        $redisCheck->method('checkRedisConnection')->willReturn(true);

        return new CheckCommand($constant, $currentInstallConfig, $dbCheck, $searchEngineCheck, $redisCheck);
    }
}
