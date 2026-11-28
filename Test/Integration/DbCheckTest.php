<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Check\DbCheck;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;

class DbCheckTest extends TestCase
{
    public function testCheckDbConnection()
    {
        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValues')->willReturn(['db-host' => '127.0.0.1', 'db-port' => '1']);

        $dbCheck = ObjectManager::getInstance()->create(DbCheck::class, [
            'currentInstallConfig' => $currentInstallConfig
        ]);

        $this->assertFalse($dbCheck->checkDbConnection());
    }
}
