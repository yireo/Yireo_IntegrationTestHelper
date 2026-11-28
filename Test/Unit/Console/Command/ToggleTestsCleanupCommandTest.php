<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Console\Command\ToggleTestsCleanupCommand;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\FileNotFound;
use Yireo\IntegrationTestHelper\Utilities\IntegrationTesting\PhpUnitFile\Constant;

class ToggleTestsCleanupCommandTest extends TestCase
{
    private const INTEGRATION_FILE = 'dev/tests/integration/phpunit.xml';
    private const QUICK_INTEGRATION_FILE = 'dev/tests/quick-integration/phpunit.xml';

    private array $changedValues = [];

    public function testName(): void
    {
        $command = new ToggleTestsCleanupCommand($this->createMock(Constant::class));
        $this->assertSame('integration_tests:toggle_tests_cleanup', $command->getName());
    }

    public function testTogglesEnabledToDisabled(): void
    {
        $display = $this->execute('enabled', []);
        $this->assertSame(['disabled'], $this->changedValues);
        $this->assertStringContainsString(
            'Constant "TESTS_CLEANUP" has been switched from "enabled" to "disabled" for file "'
            . self::INTEGRATION_FILE . '"',
            $display
        );
    }

    public function testTogglesDisabledToEnabled(): void
    {
        $this->execute('disabled', []);
        $this->assertSame(['enabled'], $this->changedValues);
    }

    public function testStateArgumentIsUsed(): void
    {
        $this->execute('enabled', ['state' => 'enabled']);
        $this->assertSame(['enabled'], $this->changedValues);
    }

    public function testInvalidStateArgumentToggles(): void
    {
        $this->execute('enabled', ['state' => 'foobar']);
        $this->assertSame(['disabled'], $this->changedValues);
    }

    public function testUnchangedValueIsReported(): void
    {
        $display = $this->execute('enabled', [], false);
        $this->assertStringContainsString('Constant "TESTS_CLEANUP" has not been changed', $display);
    }

    public function testDistFileIsSkipped(): void
    {
        $constant = $this->createMock(Constant::class);
        $constant->method('setFileName')->willReturnCallback(function (string $fileName) {
            if ($fileName !== self::INTEGRATION_FILE) {
                throw new FileNotFound('Not found');
            }
        });
        $constant->method('getValue')->willReturn('enabled');
        $constant->method('changeValue')->willThrowException(new FileNotFound('Refusing to write'));

        $commandTester = new CommandTester(new ToggleTestsCleanupCommand($constant));
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
        $this->assertStringContainsString(
            'Skipping file "' . self::INTEGRATION_FILE . '", because only a .dist version exists',
            $commandTester->getDisplay()
        );
    }

    public function testBothFilesAreProcessed(): void
    {
        $fileNames = [];
        $constant = $this->createMock(Constant::class);
        $constant->method('setFileName')->willReturnCallback(function (string $fileName) use (&$fileNames) {
            $fileNames[] = $fileName;
        });
        $constant->method('getValue')->willReturn('enabled');
        $constant->expects($this->exactly(2))->method('changeValue')->willReturn(true);

        $commandTester = new CommandTester(new ToggleTestsCleanupCommand($constant));
        $commandTester->execute([]);

        $this->assertSame([self::INTEGRATION_FILE, self::QUICK_INTEGRATION_FILE], $fileNames);
        $this->assertStringContainsString(self::QUICK_INTEGRATION_FILE, $commandTester->getDisplay());
    }

    private function execute(string $currentValue, array $arguments, bool $changeResult = true): string
    {
        $this->changedValues = [];
        $constant = $this->createMock(Constant::class);
        $constant->method('setFileName')->willReturnCallback(function (string $fileName) {
            if ($fileName !== self::INTEGRATION_FILE) {
                throw new FileNotFound('Not found');
            }
        });
        $constant->method('getValue')->with('TESTS_CLEANUP')->willReturn($currentValue);
        $constant->method('changeValue')->willReturnCallback(
            function (string $name, string $value) use ($changeResult) {
                $this->changedValues[] = $value;
                return $changeResult;
            }
        );

        $commandTester = new CommandTester(new ToggleTestsCleanupCommand($constant));
        $this->assertSame(Command::SUCCESS, $commandTester->execute($arguments));

        return $commandTester->getDisplay();
    }
}
