<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Traits;

use Magento\Framework\App\Area;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;

trait AssertDiFileIsLoaded
{
    use AssertModuleIsRegistered;
    use GetObjectManager;

    protected function assertDiFileIsLoaded(string $moduleName, string $areaCode = Area::AREA_FRONTEND)
    {
        $this->assertModuleIsRegistered($moduleName);

        $fileName = $areaCode === Area::AREA_GLOBAL ? 'di.xml' : $areaCode . '/di.xml';

        /** @var ModuleDirReader $modulesReader */
        $modulesReader = $this->om()->create(ModuleDirReader::class);
        $configFiles = array_keys($modulesReader->getConfigurationFiles($fileName)->toArray());
        $this->assertNotEmpty($configFiles, 'No "' . $fileName . '" files have been loaded at all');

        $componentRegistrar = $this->om()->get(ComponentRegistrar::class);
        $modulePath = (string)$componentRegistrar->getPath(ComponentRegistrar::MODULE, $moduleName);
        $diFile = $modulePath . '/etc/' . $fileName;

        $this->assertContains($diFile, $configFiles, 'File "' . $diFile . '" has not been loaded');
    }
}
