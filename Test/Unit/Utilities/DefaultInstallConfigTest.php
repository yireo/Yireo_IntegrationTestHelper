<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities;

use Magento\TestFramework\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Utilities\DefaultInstallConfig;

class DefaultInstallConfigTest extends TestCase
{
    use LoadTestFrameworkBootstrap;

    public function testGetValues(): void
    {
        $this->loadTestFrameworkBootstrap();
        if (!class_exists(Bootstrap::class)) {
            $this->markTestSkipped('Magento integration test framework is not available');
        }

        $values = (new DefaultInstallConfig())->getValues();

        foreach (['db-host', 'db-user', 'db-password', 'db-name', 'db-prefix', 'search-engine',
                     'elasticsearch-host', 'elasticsearch-port', 'backend-frontname'] as $key) {
            $this->assertArrayHasKey($key, $values);
        }

        $this->assertSame('localhost', $values['db-host']);
        $this->assertSame('9200', $values['elasticsearch-port']);
        $this->assertSame(Bootstrap::ADMIN_NAME, $values['admin-user']);
        $this->assertSame(Bootstrap::ADMIN_PASSWORD, $values['admin-password']);
        $this->assertSame(Bootstrap::ADMIN_EMAIL, $values['admin-email']);
        $this->assertSame(Bootstrap::ADMIN_FIRSTNAME, $values['admin-firstname']);
        $this->assertSame(Bootstrap::ADMIN_LASTNAME, $values['admin-lastname']);
    }
}
