<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Console;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Console\Command\GenerateModuleMappingCommand;

class GenerateModuleMappingCommandTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/generate-module-mapping-test-'.uniqid();
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));
    }

    public function testExecute()
    {
        $objectManager = ObjectManager::getInstance();
        $directoryList = $objectManager->create(DirectoryList::class, ['root' => $this->root]);
        $filesystem = $objectManager->create(Filesystem::class, ['directoryList' => $directoryList]);
        $command = $objectManager->create(GenerateModuleMappingCommand::class, ['filesystem' => $filesystem]);

        $commandTester = new CommandTester($command);
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));

        $moduleMapFile = $this->root.'/dev/tests/integration/module-map.json';
        $this->assertFileExists($moduleMapFile);
        $this->assertStringContainsString($moduleMapFile, $commandTester->getDisplay());

        $moduleMap = json_decode((string)file_get_contents($moduleMapFile), true);
        $componentRegistrar = $objectManager->get(ComponentRegistrar::class);
        $this->assertSame($componentRegistrar->getPaths(ComponentRegistrar::MODULE), $moduleMap);
        $this->assertSame(
            $componentRegistrar->getPath(ComponentRegistrar::MODULE, 'Yireo_IntegrationTestHelper'),
            $moduleMap['Yireo_IntegrationTestHelper']
        );
    }
}
