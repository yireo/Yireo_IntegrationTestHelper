<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Console\CommandList;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Console\Command\CheckCommand;
use Yireo\IntegrationTestHelper\Console\Command\GenerateModuleMappingCommand;
use Yireo\IntegrationTestHelper\Console\Command\ToggleTestsCleanupCommand;

class DiTest extends TestCase
{
    public function testCommandsAreRegistered()
    {
        $commands = ObjectManager::getInstance()->get(CommandList::class)->getCommands();

        $expectedCommands = [
            'Yireo_IntegrationTestHelper::toggleTestsCleanup' => [
                ToggleTestsCleanupCommand::class,
                'integration_tests:toggle_tests_cleanup',
            ],
            'Yireo_IntegrationTestHelper::check' => [CheckCommand::class, 'integration_tests:check'],
            'Yireo_IntegrationTestHelper::generateModuleMapping' => [
                GenerateModuleMappingCommand::class,
                'integration_tests:generate-module-mapping',
            ],
        ];

        foreach ($expectedCommands as $itemName => [$className, $commandName]) {
            $this->assertArrayHasKey($itemName, $commands);
            $this->assertInstanceOf($className, $commands[$itemName]);
            $this->assertSame($commandName, $commands[$itemName]->getName());
        }
    }
}
