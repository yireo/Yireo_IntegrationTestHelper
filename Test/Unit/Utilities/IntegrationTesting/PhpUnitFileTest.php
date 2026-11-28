<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities\IntegrationTesting;

use Magento\Framework\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\DriverPool;
use Magento\Framework\Filesystem\File\ReadFactory;
use Magento\Framework\Filesystem\File\WriteFactory;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\FileNotFound;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\InvalidContent;
use Yireo\IntegrationTestHelper\Utilities\IntegrationTesting\PhpUnitFile;

class PhpUnitFileTest extends TestCase
{
    private const FILE = 'dev/tests/integration/phpunit.xml';
    private const XML = '<phpunit><php><const name="TESTS_CLEANUP" value="enabled"/></php></phpunit>';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/phpunit-file-test-'.uniqid();
        mkdir($this->root.'/dev/tests/integration', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));
    }

    public function testGetFilePathPrefersNonDistFile(): void
    {
        $this->writeFile(self::FILE, self::XML);
        $this->writeFile(self::FILE.'.dist', self::XML);

        $this->assertSame($this->root.'/'.self::FILE, $this->getPhpUnitFile()->getFilePath());
    }

    public function testGetFilePathFallsBackToDistFile(): void
    {
        $this->writeFile(self::FILE.'.dist', self::XML);

        $this->assertSame($this->root.'/'.self::FILE.'.dist', $this->getPhpUnitFile()->getFilePath());
    }

    public function testGetFilePathThrowsExceptionWhenNoFileExists(): void
    {
        $this->expectException(FileNotFound::class);
        $this->getPhpUnitFile()->getFilePath();
    }

    public function testSetFileNameThrowsExceptionWhenFileDoesNotExist(): void
    {
        $this->expectException(FileNotFound::class);
        $this->getPhpUnitFile()->setFileName('dev/tests/quick-integration/phpunit.xml');
    }

    public function testSetFileNameChangesFile(): void
    {
        $this->writeFile('other.xml', self::XML);
        $phpUnitFile = $this->getPhpUnitFile();
        $phpUnitFile->setFileName('other.xml');

        $this->assertSame($this->root.'/other.xml', $phpUnitFile->getFilePath());
    }

    public function testGetContent(): void
    {
        $this->writeFile(self::FILE, self::XML);
        $this->assertSame(self::XML, $this->getPhpUnitFile()->getContent());
    }

    public function testGetContentThrowsExceptionForEmptyFile(): void
    {
        $this->writeFile(self::FILE, '');
        $this->expectException(InvalidContent::class);
        $this->getPhpUnitFile()->getContent();
    }

    public function testGetContentThrowsExceptionForNonPhpUnitFile(): void
    {
        $this->writeFile(self::FILE, '<foobar/>');
        $this->expectException(InvalidContent::class);
        $this->getPhpUnitFile()->getContent();
    }

    public function testWriteContent(): void
    {
        $this->writeFile(self::FILE, self::XML);
        $newContent = str_replace('enabled', 'disabled', self::XML);

        $this->assertTrue($this->getPhpUnitFile()->writeContent($newContent));
        $this->assertSame($newContent, file_get_contents($this->root.'/'.self::FILE));
    }

    public function testWriteContentThrowsExceptionForInvalidContent(): void
    {
        $this->writeFile(self::FILE, self::XML);

        try {
            $this->getPhpUnitFile()->writeContent('<foobar/>');
            $this->fail('Expected exception InvalidContent');
        } catch (InvalidContent $invalidContent) {
            $this->assertSame(self::XML, file_get_contents($this->root.'/'.self::FILE));
        }
    }

    public function testWriteContentDoesNotWriteToDistFile(): void
    {
        $this->writeFile(self::FILE.'.dist', self::XML);

        try {
            $this->getPhpUnitFile()->writeContent(str_replace('enabled', 'disabled', self::XML));
            $this->fail('Expected exception FileNotFound');
        } catch (FileNotFound $fileNotFound) {
            $this->assertSame(self::XML, file_get_contents($this->root.'/'.self::FILE.'.dist'));
            $this->assertFileDoesNotExist($this->root.'/'.self::FILE);
        }
    }

    private function getPhpUnitFile(): PhpUnitFile
    {
        $directoryList = $this->createMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn($this->root);

        return new PhpUnitFile(
            $directoryList,
            new ReadFactory(new DriverPool()),
            new WriteFactory(new DriverPool())
        );
    }

    private function writeFile(string $fileName, string $content): void
    {
        file_put_contents($this->root.'/'.$fileName, $content);
    }
}
