<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Utilities;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;
use Yireo\IntegrationTestHelper\Utilities\DefaultInstallConfig;

class CurrentInstallConfigTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/current-install-config-test-'.uniqid();
        mkdir($this->root.'/dev/tests/integration/etc', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));
    }

    public function testGetValuesMergesInstallConfigWithDefaults()
    {
        $this->createInstallConfig('install-config-mysql.php', ['db-host' => 'mysql', 'foo' => 'bar']);

        $values = $this->getCurrentInstallConfig()->getValues();
        $defaultValues = (new DefaultInstallConfig())->getValues();

        $this->assertSame('mysql', $values['db-host']);
        $this->assertSame('bar', $values['foo']);
        $this->assertSame($defaultValues['db-user'], $values['db-user']);
    }

    public function testGetValuesFallsBackToDistFile()
    {
        $this->createInstallConfig('install-config-mysql.php.dist', ['db-host' => 'dist']);
        $this->assertSame('dist', $this->getCurrentInstallConfig()->getValue('db-host'));
    }

    public function testGetValueReturnsNullForUnknownKey()
    {
        $this->createInstallConfig('install-config-mysql.php', []);
        $this->assertNull($this->getCurrentInstallConfig()->getValue('unknown-key'));
    }

    public function testGetValuesThrowsExceptionWithoutInstallConfig()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not found');
        $this->getCurrentInstallConfig()->getValues();
    }

    public function testGetValuesThrowsExceptionForInvalidInstallConfig()
    {
        file_put_contents($this->root.'/dev/tests/integration/etc/install-config-mysql.php', '<?php return "foo";');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not return an array');
        $this->getCurrentInstallConfig()->getValues();
    }

    private function getCurrentInstallConfig(): CurrentInstallConfig
    {
        $objectManager = ObjectManager::getInstance();
        $directoryList = $objectManager->create(DirectoryList::class, ['root' => $this->root]);

        return $objectManager->create(CurrentInstallConfig::class, ['directoryList' => $directoryList]);
    }

    private function createInstallConfig(string $fileName, array $values): void
    {
        file_put_contents(
            $this->root.'/dev/tests/integration/etc/'.$fileName,
            '<?php return '.var_export($values, true).';'
        );
    }
}
