<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Console\Command;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Console\Command\GenerateModuleMappingCommand;

class GenerateModuleMappingCommandTest extends TestCase
{
    private const PATHS = [
        'Foo_Bar' => '/var/www/html/vendor/foo/bar',
        'Foo_Baz' => '/var/www/html/app/code/Foo/Baz',
    ];

    public function testName(): void
    {
        $command = new GenerateModuleMappingCommand(
            $this->createMock(ComponentRegistrar::class),
            $this->createMock(Filesystem::class)
        );

        $this->assertSame('integration_tests:generate-module-mapping', $command->getName());
    }

    public function testWritesModuleMap(): void
    {
        $directory = $this->createMock(WriteInterface::class);
        $directory->expects($this->once())
            ->method('writeFile')
            ->with(
                'dev/tests/integration/module-map.json',
                json_encode(self::PATHS, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        $directory->method('getAbsolutePath')->willReturn('/var/www/html/dev/tests/integration/module-map.json');

        $commandTester = new CommandTester($this->getCommand($directory));
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
        $this->assertStringContainsString(
            'Written module map to /var/www/html/dev/tests/integration/module-map.json',
            $commandTester->getDisplay()
        );
    }

    public function testReturnsFailureWhenFileCannotBeWritten(): void
    {
        $directory = $this->createMock(WriteInterface::class);
        $directory->method('writeFile')->willThrowException(new FileSystemException(new Phrase('Not writable')));

        $commandTester = new CommandTester($this->getCommand($directory));
        $this->assertSame(Command::FAILURE, $commandTester->execute([]));
        $this->assertStringContainsString(
            'Unable to write dev/tests/integration/module-map.json',
            $commandTester->getDisplay()
        );
    }

    private function getCommand(WriteInterface $directory): GenerateModuleMappingCommand
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPaths')->with(ComponentRegistrar::MODULE)->willReturn(self::PATHS);

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->with(DirectoryList::ROOT)->willReturn($directory);

        return new GenerateModuleMappingCommand($componentRegistrar, $filesystem);
    }
}
