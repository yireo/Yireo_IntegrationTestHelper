<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Traits;

use Magento\Framework\Component\ComponentRegistrar;
use PhpToken;
use Symfony\Component\Finder\Finder;

trait AssertAllClassesAreInstantiable
{
    use GetObjectManager;

    public function assertAllClassesAreInstantiable(
        string $moduleName,
        string $baseNamespace
    ) {
        $componentRegistrar = $this->om()->get(ComponentRegistrar::class);
        $modulePath = $componentRegistrar->getPath('module', $moduleName);
        $finder = new Finder();
        $finder->in($modulePath);
        $finder->exclude('Test/');
        $files = $finder->files()->notName('registration.php')->name('*.php');

        $fileCount = 0;
        $instanceCount = 0;

        foreach ($files as $file) {
            if (false === $this->declaresClassOrInterface($file->getContents())) {
                continue;
            }

            $fileCount++;
            $classRelativePath = str_replace(['.php', '/'], ['', '\\'], $file->getRelativePathname());
            $className = $baseNamespace.'\\'.$classRelativePath;

            $mock = $this->getMockBuilder($className)
                ->disableOriginalConstructor()
                ->getMock();

            $this->assertInstanceOf($className, $mock);
            $instanceCount++;
        }

        $this->assertEquals($fileCount, $instanceCount);
    }

    private function declaresClassOrInterface(string $code): bool
    {
        $previousToken = null;
        foreach (PhpToken::tokenize($code) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }

            if ($token->is([T_CLASS, T_INTERFACE])
                && $previousToken?->is([T_DOUBLE_COLON, T_NEW]) !== true) {
                return true;
            }

            $previousToken = $token;
        }

        return false;
    }
}
