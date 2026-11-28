<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Traits;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\AssertionFailedError;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\Adminhtml\AssertAclResourceExists;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\Layout\AssertHandleInLayout;

class TraitsTest extends AbstractTestCase
{
    use AssertAclResourceExists;
    use AssertAllClassesAreInstantiable;
    use AssertAreaCodeEquals;
    use AssertDatabaseQueryCount;
    use AssertHandleInLayout;
    use AssertTableHasRecordCount;

    private const MODULE_NAME = 'Yireo_IntegrationTestHelper';
    private const STORE_CHECK_PLUGIN = 'Magento\\Store\\App\\Action\\Plugin\\StoreCheck';

    public function testGetObjectManager()
    {
        $this->assertInstanceOf(ObjectManagerInterface::class, $this->om());
        $this->assertSame($this->om(), $this->getObjectManager());
    }

    public function testGetModulePath()
    {
        $modulePath = $this->getModulePath(self::MODULE_NAME);
        $this->assertFileExists($modulePath.'/etc/module.xml');
    }

    public function testGetModulePathFailsForUnknownModule()
    {
        $this->expectException(AssertionFailedError::class);
        $this->getModulePath('Yireo_DoesNotExist');
    }

    public function testModuleAssertions()
    {
        $this->assertModuleIsRegistered(self::MODULE_NAME);
        $this->assertModuleIsEnabled(self::MODULE_NAME);
        $this->assertModuleIsRegisteredForReal(self::MODULE_NAME);
    }

    public function testAssertModuleIsEnabledFailsForUnknownModule()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertModuleIsEnabled('Yireo_DoesNotExist');
    }

    public function testSetAreaCode()
    {
        $this->setAreaCode(Area::AREA_ADMINHTML);
        $this->assertAreaCodeEquals(Area::AREA_ADMINHTML);

        $this->setAreaCodeToFrontend();
        $this->assertAreaCodeEquals(Area::AREA_FRONTEND);
    }

    public function testAssertDiFileIsLoadedForGlobalArea()
    {
        $this->assertDiFileIsLoaded(self::MODULE_NAME, Area::AREA_GLOBAL);
    }

    public function testAssertDiFileIsLoadedForFrontendArea()
    {
        $this->assertDiFileIsLoaded('Magento_Catalog');
    }

    public function testAssertDiFileIsLoadedFailsForMissingFile()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertDiFileIsLoaded(self::MODULE_NAME, Area::AREA_FRONTEND);
    }

    public function testAssertPreferenceOf()
    {
        $this->assertPreferenceOf(Config::class, ScopeConfigInterface::class);
    }

    public function testAssertInterceptorPluginIsRegistered()
    {
        $this->assertInterceptorPluginIsRegistered(ActionInterface::class, self::STORE_CHECK_PLUGIN, 'storeCheck');
    }

    public function testAssertInterceptorPluginIsRegisteredFailsForUnknownPlugin()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertInterceptorPluginIsRegistered(ActionInterface::class, self::STORE_CHECK_PLUGIN, 'yireoDoesNotExist');
    }

    public function testAssertStoreConfigValueEquals()
    {
        $this->assertStoreConfigValueEquals('grid-list', 'catalog/frontend/list_mode');
        $this->assertStoreConfigValueEquals('grid-list', 'catalog/frontend/list_mode', 'store');
        $this->assertStoreConfigValueEquals('grid-list', 'catalog/frontend/list_mode', 'store', 'default');
    }

    public function testAssertStoreConfigValueEqualsFailsForOtherValue()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertStoreConfigValueEquals('list', 'catalog/frontend/list_mode');
    }

    public function testAssertTableHasRecordCount()
    {
        $this->assertTableHasRecordCount(2, 'store_website');
    }

    public function testAssertDatabaseQueryCount()
    {
        $connection = $this->om()->get(ResourceConnection::class)->getConnection();
        $this->startDatabaseQueryCount();
        $connection->fetchOne('SELECT 1');
        $connection->fetchOne('SELECT 2');
        $connection->fetchOne('SELECT 3');
        $this->assertDatabaseQueryCount(3);
    }

    public function testAssertDatabaseQueryCountWithoutQueries()
    {
        $this->startDatabaseQueryCount();
        $this->assertDatabaseQueryCount(0);
    }

    public function testAssertAllClassesAreInstantiable()
    {
        $this->assertAllClassesAreInstantiable(self::MODULE_NAME, 'Yireo\IntegrationTestHelper');
    }

    public function testAssertAclResourceExists()
    {
        $this->assertAclResourceExists('Magento_Backend::admin');
    }

    public function testAssertAclResourceExistsFailsForUnknownResource()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertAclResourceExists('Yireo_DoesNotExist::foobar');
    }

    public function testAssertHandleInLayout()
    {
        $this->om()->get(LayoutInterface::class)->getUpdate()->addHandle('yireo_integration_test_helper');
        $this->assertHandleInLayout('yireo_integration_test_helper');
    }

    public function testAssertHandleInLayoutFailsForMissingHandle()
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertHandleInLayout('yireo_does_not_exist');
    }
}
