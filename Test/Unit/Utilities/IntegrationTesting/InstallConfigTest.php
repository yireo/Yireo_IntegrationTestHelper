<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities\IntegrationTesting;

use Magento\Framework\Filesystem\DirectoryList;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Utilities\IntegrationTesting\InstallConfig;

class InstallConfigTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        if (!function_exists('exec')) {
            $this->markTestSkipped('Function exec() is disabled');
        }

        $this->root = sys_get_temp_dir().'/install-config-test-'.uniqid();
        mkdir($this->root.'/dev/tests/integration/framework', 0777, true);
        mkdir($this->root.'/dev/tests/integration/etc', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));
    }

    public function testGetConfigValues(): void
    {
        $this->createAutoloadFile();
        $this->createInstallConfig('install-config-mysql.php', ['db-host' => 'mysql', 'db-port' => 3306]);

        $installConfig = $this->getInstallConfig();
        $this->assertSame(['db-host' => 'mysql', 'db-port' => 3306], $installConfig->getConfigValues());
        $this->assertSame('mysql', $installConfig->getConfigValue('db-host'));
        $this->assertSame('3306', $installConfig->getConfigValue('db-port'));
        $this->assertSame('', $installConfig->getConfigValue('unknown'));
    }

    public function testGetConfigValuesFallsBackToDistFile(): void
    {
        $this->createAutoloadFile();
        $this->createInstallConfig('install-config-mysql.php.dist', ['db-host' => 'dist']);

        $this->assertSame('dist', $this->getInstallConfig()->getConfigValue('db-host'));
    }

    public function testGetConfigValuesIsCached(): void
    {
        $this->createAutoloadFile();
        $this->createInstallConfig('install-config-mysql.php', ['db-host' => 'mysql']);

        $installConfig = $this->getInstallConfig();
        $this->assertSame('mysql', $installConfig->getConfigValue('db-host'));

        $this->createInstallConfig('install-config-mysql.php', ['db-host' => 'changed']);
        $this->assertSame('mysql', $installConfig->getConfigValue('db-host'));
    }

    public function testGetConfigValuesWithoutTestFramework(): void
    {
        $this->createInstallConfig('install-config-mysql.php', ['db-host' => 'mysql']);
        $this->assertSame([], $this->getInstallConfig()->getConfigValues());
    }

    public function testGetConfigValuesWithoutInstallConfig(): void
    {
        $this->createAutoloadFile();
        $this->assertSame([], $this->getInstallConfig()->getConfigValues());
    }

    public function testGetConfigValuesWithInvalidInstallConfig(): void
    {
        $this->createAutoloadFile();
        file_put_contents($this->root.'/dev/tests/integration/etc/install-config-mysql.php', '<?php return "foo";');
        $this->assertSame([], $this->getInstallConfig()->getConfigValues());
    }

    public function testGetConfigValuesWithInvalidRoot(): void
    {
        $this->assertSame([], $this->getInstallConfig($this->root.'/does-not-exist')->getConfigValues());
    }

    private function getInstallConfig(?string $root = null): InstallConfig
    {
        $directoryList = $this->createMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn($root ?? $this->root);

        return new InstallConfig($directoryList);
    }

    private function createAutoloadFile(): void
    {
        file_put_contents($this->root.'/dev/tests/integration/framework/autoload.php', '<?php');
    }

    private function createInstallConfig(string $fileName, array $values): void
    {
        file_put_contents(
            $this->root.'/dev/tests/integration/etc/'.$fileName,
            '<?php return '.var_export($values, true).';'
        );
    }
}
