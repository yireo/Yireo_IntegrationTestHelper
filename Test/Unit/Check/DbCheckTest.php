<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Check;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Check\DbCheck;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;

class DbCheckTest extends TestCase
{
    #[DataProvider('getDsnInjectionValues')]
    public function testCheckDbConnectionRejectsSemicolonsInDsn(array $config): void
    {
        $this->assertFalse($this->getDbCheck($config)->checkDbConnection());
    }

    public static function getDsnInjectionValues(): array
    {
        return [
            'host' => [['db-host' => '127.0.0.1;unix_socket=/tmp/mysql.sock', 'db-name' => 'magento']],
            'port' => [['db-host' => '127.0.0.1', 'db-port' => '3306;dbname=other', 'db-name' => 'magento']],
            'name' => [['db-host' => '127.0.0.1', 'db-name' => 'magento;host=example.com']],
        ];
    }

    public function testCheckDbConnectionReturnsFalseForUnreachableServer(): void
    {
        $dbCheck = $this->getDbCheck([
            'db-host' => '127.0.0.1',
            'db-port' => '1',
            'db-user' => 'root',
            'db-password' => 'root',
            'db-name' => 'magento',
        ]);

        $this->assertFalse($dbCheck->checkDbConnection());
    }

    public function testCheckDbConnectionReturnsFalseForEmptyConfig(): void
    {
        $this->assertFalse($this->getDbCheck(['db-port' => '1'])->checkDbConnection());
    }

    private function getDbCheck(array $config): DbCheck
    {
        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValues')->willReturn($config);

        return new DbCheck($currentInstallConfig);
    }
}
