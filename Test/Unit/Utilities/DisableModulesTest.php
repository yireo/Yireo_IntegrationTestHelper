<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities;

use InvalidArgumentException;
use Magento\Framework\Component\ComponentRegistrar;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Utilities\DisableModules;

class DisableModulesTest extends TestCase
{
    private const ENV_VARIABLES = ['MAGENTO_MODULE', 'MAGENTO_MODULE_FOLDER', 'DISABLE_INVENTORY', 'MAGENTO_GRAPHQL'];

    private static string $root;
    private array $backupEnv = [];
    private array $backupServer = [];
    private array $tempRoots = [];

    public static function setUpBeforeClass(): void
    {
        self::$root = sys_get_temp_dir().'/disable-modules-test-'.uniqid();
        mkdir(self::$root.'/app/etc', 0777, true);
        touch(self::$root.'/app/etc/di.xml');

        $modules = [
            'Test_DisableModulesA' => ['Test_DisableModulesB'],
            'Test_DisableModulesB' => ['Test_DisableModulesC', 'Test_DisableModulesA'],
            'Test_DisableModulesC' => [],
            'Test_DisableModulesD' => [],
        ];

        $config = [];
        foreach ($modules as $moduleName => $sequence) {
            $config[$moduleName] = 1;
            $modulePath = self::$root.'/modules/'.$moduleName;
            mkdir($modulePath.'/etc', 0777, true);
            file_put_contents($modulePath.'/etc/module.xml', self::getModuleXml($moduleName, $sequence));
            ComponentRegistrar::register(ComponentRegistrar::MODULE, $moduleName, $modulePath);
        }

        file_put_contents(self::$root.'/app/etc/config.php', '<?php return '.var_export(['modules' => $config], true).';');
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf '.escapeshellarg(self::$root));
    }

    protected function setUp(): void
    {
        foreach (self::ENV_VARIABLES as $variable) {
            $this->backupEnv[$variable] = $_ENV[$variable] ?? null;
            $this->backupServer[$variable] = $_SERVER[$variable] ?? null;
            unset($_ENV[$variable], $_SERVER[$variable]);
        }
    }

    protected function tearDown(): void
    {
        foreach (self::ENV_VARIABLES as $variable) {
            unset($_ENV[$variable], $_SERVER[$variable]);
            if ($this->backupEnv[$variable] !== null) {
                $_ENV[$variable] = $this->backupEnv[$variable];
            }

            if ($this->backupServer[$variable] !== null) {
                $_SERVER[$variable] = $this->backupServer[$variable];
            }
        }

        foreach ($this->tempRoots as $tempRoot) {
            exec('rm -rf '.escapeshellarg($tempRoot));
        }
    }

    public function testConstructorThrowsExceptionForMissingDirectory(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DisableModules(self::$root.'/does-not-exist');
    }

    public function testConstructorThrowsExceptionForNonMagentoDirectory(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DisableModules(self::$root.'/modules');
    }

    public function testGetModulesFromConfigWithoutConfigFile(): void
    {
        $root = $this->createRoot(null);
        $this->assertSame([], (new DisableModules($root))->getModulesFromConfig());
    }

    public function testGetModulesFromConfigWithInvalidConfigFile(): void
    {
        $root = $this->createRoot(null);
        file_put_contents($root.'/app/etc/config.php', '<?php return "foobar";');
        $this->assertSame([], (new DisableModules($root))->getModulesFromConfig());
    }

    public function testDisableAllReturnsSortedList(): void
    {
        $root = $this->createRoot(['Magento_Catalog' => 1, 'Foo_Bar' => 1, 'Vendor_Disabled' => 0]);
        $disabledModules = (new DisableModules($root))->disableAll()->get();

        $this->assertSame(['Foo_Bar', 'Magento_Catalog', 'Vendor_Disabled'], $disabledModules);
    }

    public function testGetReturnsListWithoutDuplicates(): void
    {
        $root = $this->createRoot(['Magento_Elasticsearch7' => 1, 'Foo_Bar' => 1]);
        $disabledModules = (new DisableModules($root))
            ->disableByPattern('Magento_Elasticsearch7')
            ->disableByPattern('Magento_Elasticsearch')
            ->disableByPattern('Foo')
            ->get();

        $this->assertSame(['Foo_Bar', 'Magento_Elasticsearch7'], $disabledModules);
        $this->assertTrue(array_is_list($disabledModules));
    }

    public function testEnableMagento(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableAll()->enableMagento();

        $this->assertSame(['Foo_Bar', 'Magento_AdminAnalytics', 'Magento_CatalogSampleData'], $disableModules->get());
    }

    public function testEnableMagentoDisablesInventoryWhenRequested(): void
    {
        $_ENV['DISABLE_INVENTORY'] = '1';
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableAll()->enableMagento();

        $this->assertSame(
            ['Foo_Bar', 'Magento_AdminAnalytics', 'Magento_CatalogSampleData', 'Magento_InventoryApi'],
            $disableModules->get()
        );
    }

    public function testEnableByPatternIsCaseInsensitive(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableAll()->enableByPattern('catalog');

        $this->assertSame(['Foo_Bar', 'Magento_AdminAnalytics', 'Magento_InventoryApi'], $disableModules->get());
    }

    public function testEnableByRegexPattern(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))
            ->disableAll()
            ->enableByRegexPattern('/^Magento_/');

        $this->assertSame(['Foo_Bar'], $disableModules->get());
    }

    public function testDisableByPattern(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableByPattern('inventory');
        $this->assertSame(['Magento_InventoryApi'], $disableModules->get());
    }

    public function testDisableMagentoInventory(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableMagentoInventory();
        $this->assertSame(['Magento_InventoryApi'], $disableModules->get());
    }

    public function testDisableGraphQl(): void
    {
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableGraphQl();
        $this->assertSame(['Magento_CatalogGraphQl'], $disableModules->get());
    }

    public function testDisableGraphQlIsSkippedWhenGraphQlIsRequested(): void
    {
        $_ENV['MAGENTO_GRAPHQL'] = '1';
        $disableModules = (new DisableModules($this->createMagentoRoot()))->disableGraphQl();
        $this->assertSame([], $disableModules->get());
    }

    public function testDisableDisabledAnyway(): void
    {
        $root = $this->createRoot(['Foo_Bar' => 1, 'Vendor_Disabled' => 0]);
        $this->assertSame(['Vendor_Disabled'], (new DisableModules($root))->disableDisabledAnyway()->get());
    }

    public function testIsModuleEnabled(): void
    {
        $disableModules = new DisableModules($this->createRoot(['Foo_Bar' => 1, 'Vendor_Disabled' => 0]));
        $this->assertTrue($disableModules->isModuleEnabled('Foo_Bar'));
        $this->assertFalse($disableModules->isModuleEnabled('Vendor_Disabled'));
        $this->assertFalse($disableModules->isModuleEnabled('Vendor_Unknown'));
    }

    public function testEnableSwissupSearchMysqlLegacyWithoutSwissupModule(): void
    {
        $root = $this->createRoot(['Magento_Elasticsearch7' => 1]);
        $this->assertSame([], (new DisableModules($root))->enableSwissupSearchMysqlLegacy()->get());
    }

    public function testEnableSwissupSearchMysqlLegacyWithSwissupModule(): void
    {
        $root = $this->createRoot([
            'Swissup_SearchMysqlLegacy' => 1,
            'Magento_Elasticsearch' => 1,
            'Magento_Elasticsearch7' => 1,
            'Magento_InventoryElasticsearch' => 1,
            'Magento_Catalog' => 1,
        ]);

        $this->assertSame(
            ['Magento_Elasticsearch', 'Magento_Elasticsearch7', 'Magento_InventoryElasticsearch'],
            (new DisableModules($root))->enableSwissupSearchMysqlLegacy()->get()
        );
    }

    public function testEnableByMagentoModuleEnvWithMultipleModules(): void
    {
        $_ENV['MAGENTO_MODULE'] = 'Test_DisableModulesC, Test_DisableModulesD';
        $disableModules = (new DisableModules(self::$root))->disableAll();

        $this->assertSame(['Test_DisableModulesA', 'Test_DisableModulesB'], $this->getDisabledTestModules($disableModules));
    }

    public function testEnableByMagentoModuleEnvIsReadFromServerVariables(): void
    {
        $_SERVER['MAGENTO_MODULE'] = 'Test_DisableModulesD';
        $disableModules = (new DisableModules(self::$root))->disableAll();

        $this->assertSame(
            ['Test_DisableModulesA', 'Test_DisableModulesB', 'Test_DisableModulesC'],
            $this->getDisabledTestModules($disableModules)
        );
    }

    public function testEnableByMagentoModuleFolderEnvWithRelativePath(): void
    {
        $_ENV['MAGENTO_MODULE_FOLDER'] = 'modules/Test_DisableModulesD';
        $disableModules = (new DisableModules(self::$root))->disableAll();

        $this->assertSame(
            ['Test_DisableModulesA', 'Test_DisableModulesB', 'Test_DisableModulesC'],
            $this->getDisabledTestModules($disableModules)
        );
    }

    public function testEnableByMagentoModuleFolderEnvWithInvalidFolder(): void
    {
        $_ENV['MAGENTO_MODULE_FOLDER'] = 'modules/does-not-exist';
        $disableModules = (new DisableModules(self::$root))->disableAll();

        $this->assertCount(4, $this->getDisabledTestModules($disableModules));
    }

    public function testEnableByMagentoModuleFolderEnvReadsModuleJson(): void
    {
        $moduleFolder = self::$root.'/extra/Test_DisableModulesWithJson';
        mkdir($moduleFolder.'/etc', 0777, true);
        file_put_contents($moduleFolder.'/etc/module.xml', self::getModuleXml('Test_DisableModulesD', []));
        file_put_contents($moduleFolder.'/MODULE.json', json_encode(['modules' => ['Test_DisableModulesC']]));

        $_ENV['MAGENTO_MODULE_FOLDER'] = $moduleFolder;
        $disableModules = (new DisableModules(self::$root))->disableAll();

        $this->assertSame(['Test_DisableModulesA', 'Test_DisableModulesB'], $this->getDisabledTestModules($disableModules));
    }

    public function testEnableByNameUsesModuleMapFile(): void
    {
        $root = $this->createRoot(['Test_MapModuleA' => 1, 'Test_MapModuleB' => 1, 'Test_MapModuleC' => 1]);
        $modulePath = $root.'/map/Test_MapModuleA';
        mkdir($modulePath.'/etc', 0777, true);
        file_put_contents($modulePath.'/etc/module.xml', self::getModuleXml('Test_MapModuleA', ['Test_MapModuleB']));
        mkdir($root.'/dev/tests/integration', 0777, true);
        file_put_contents(
            $root.'/dev/tests/integration/module-map.json',
            json_encode(['Test_MapModuleA' => $modulePath])
        );

        $disableModules = (new DisableModules($root))->disableAll()->enableByName('Test_MapModuleA');
        $this->assertSame(['Test_MapModuleC'], $disableModules->get());
    }

    public function testToString(): void
    {
        $root = $this->createRoot(['Magento_Catalog' => 1, 'Foo_Bar' => 1]);
        $this->assertSame('Foo_Bar,Magento_Catalog', (new DisableModules($root))->disableAll()->toString());
    }

    public function testEnableByNameEnablesDependenciesTransitively(): void
    {
        $disableModules = (new DisableModules(self::$root))
            ->disableAll()
            ->enableByName('Test_DisableModulesA');

        $this->assertSame(['Test_DisableModulesD'], $this->getDisabledTestModules($disableModules));
    }

    public function testEnableByMagentoModuleFolderEnvEnablesDependenciesTransitively(): void
    {
        $_ENV['MAGENTO_MODULE_FOLDER'] = self::$root.'/modules/Test_DisableModulesA';

        try {
            $disableModules = (new DisableModules(self::$root))
                ->disableAll()
                ->enableByMagentoModuleFolderEnv();
        } finally {
            unset($_ENV['MAGENTO_MODULE_FOLDER']);
        }

        $this->assertSame(['Test_DisableModulesD'], $this->getDisabledTestModules($disableModules));
    }

    private function getDisabledTestModules(DisableModules $disableModules): array
    {
        $disabledModules = $disableModules->get();
        $this->assertTrue(array_is_list($disabledModules));

        return array_values(array_filter(
            $disabledModules,
            fn($module) => str_starts_with($module, 'Test_DisableModules')
        ));
    }

    private function createMagentoRoot(): string
    {
        return $this->createRoot([
            'Foo_Bar' => 1,
            'Magento_AdminAnalytics' => 1,
            'Magento_Catalog' => 1,
            'Magento_CatalogGraphQl' => 1,
            'Magento_CatalogSampleData' => 1,
            'Magento_InventoryApi' => 1,
        ]);
    }

    private function createRoot(?array $modules): string
    {
        $root = sys_get_temp_dir().'/disable-modules-test-'.uniqid();
        mkdir($root.'/app/etc', 0777, true);
        touch($root.'/app/etc/di.xml');
        $this->tempRoots[] = $root;

        if ($modules !== null) {
            file_put_contents($root.'/app/etc/config.php', '<?php return '.var_export(['modules' => $modules], true).';');
        }

        return $root;
    }

    private static function getModuleXml(string $moduleName, array $sequence): string
    {
        $sequenceXml = '';
        foreach ($sequence as $dependency) {
            $sequenceXml .= '<module name="'.$dependency.'"/>';
        }

        return '<?xml version="1.0"?><config><module name="'.$moduleName.'"><sequence>'
            .$sequenceXml.'</sequence></module></config>';
    }
}
