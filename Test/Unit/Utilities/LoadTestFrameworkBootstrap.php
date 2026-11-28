<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Utilities;

use Composer\InstalledVersions;
use Magento\TestFramework\Bootstrap;

trait LoadTestFrameworkBootstrap
{
    private function loadTestFrameworkBootstrap(): void
    {
        if (class_exists(Bootstrap::class)) {
            return;
        }

        $root = defined('BP') ? BP : (string)realpath(InstalledVersions::getRootPackage()['install_path']);
        $bootstrapFile = $root.'/dev/tests/integration/framework/Magento/TestFramework/Bootstrap.php';
        if (is_file($bootstrapFile)) {
            require_once $bootstrapFile;
        }
    }
}
