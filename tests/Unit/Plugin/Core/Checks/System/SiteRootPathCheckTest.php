<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\System;

use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\System\SiteRootPathCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SiteRootPathCheck::class)]
class SiteRootPathCheckTest extends TestCase
{
    private SiteRootPathCheck $siteRootPathCheck;

    private string $siteRoot;

    protected function setUp(): void
    {
        $this->siteRootPathCheck = new SiteRootPathCheck();
        $this->siteRoot = sys_get_temp_dir() . '/hc-site-root-' . uniqid('', true);
        mkdir($this->siteRoot . '/includes', 0777, true);
        mkdir($this->siteRoot . '/libraries', 0777, true);
        touch($this->siteRoot . '/includes/defines.php');
        touch($this->siteRoot . '/libraries/bootstrap.php');
        touch($this->siteRoot . '/configuration.php');
    }

    protected function tearDown(): void
    {
        foreach (['includes/defines.php', 'libraries/bootstrap.php', 'configuration.php', 'a-file.txt'] as $file) {
            if (is_file($this->siteRoot . '/' . $file)) {
                unlink($this->siteRoot . '/' . $file);
            }
        }

        foreach (['includes', 'libraries', ''] as $directory) {
            if (is_dir($this->siteRoot . '/' . $directory)) {
                rmdir($this->siteRoot . '/' . $directory);
            }
        }
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('system.site_root_path', $this->siteRootPathCheck->getSlug());
    }

    public function testGetCategoryReturnsSystem(): void
    {
        $this->assertSame('system', $this->siteRootPathCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->siteRootPathCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $this->assertNotEmpty($this->siteRootPathCheck->getTitle());
    }

    public function testGetDocsUrlReturnsValidUrl(): void
    {
        $url = $this->siteRootPathCheck->getDocsUrl();

        $this->assertStringStartsWith('https://', $url);
        $this->assertStringContainsString('SiteRootPathCheck', $url);
    }

    public function testRunReturnsValidResultForCurrentEnvironment(): void
    {
        $healthCheckResult = $this->siteRootPathCheck->run();

        $this->assertSame('system.site_root_path', $healthCheckResult->slug);
        $this->assertSame('system', $healthCheckResult->category);
        $this->assertSame('core', $healthCheckResult->provider);
        // The test JPATH_ROOT is a real absolute directory, so it is never critical.
        $this->assertContains($healthCheckResult->healthStatus, [HealthStatus::Good, HealthStatus::Warning]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function emptyPathProvider(): array
    {
        return [
            'empty string' => [''],
            'whitespace only' => ['   '],
        ];
    }

    #[DataProvider('emptyPathProvider')]
    public function testEmptyPathIsCritical(string $path): void
    {
        $healthCheckResult = $this->evaluate($path);

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_CRITICAL_EMPTY', $healthCheckResult->description);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function filesystemRootProvider(): array
    {
        return [
            'unix root' => ['/'],
            'repeated slashes' => ['//'],
            'backslash root' => ['\\'],
            'windows drive' => ['C:\\'],
            'windows drive forward slash' => ['C:/'],
            'bare windows drive' => ['D:'],
        ];
    }

    #[DataProvider('filesystemRootProvider')]
    public function testFilesystemRootIsCritical(string $path): void
    {
        $healthCheckResult = $this->evaluate($path);

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_CRITICAL_FILESYSTEM_ROOT', $healthCheckResult->description);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function relativePathProvider(): array
    {
        return [
            'dot' => ['.'],
            'relative folder' => ['public_html'],
            'parent folder' => ['../www'],
        ];
    }

    #[DataProvider('relativePathProvider')]
    public function testRelativePathIsCritical(string $path): void
    {
        $healthCheckResult = $this->evaluate($path);

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_CRITICAL_RELATIVE', $healthCheckResult->description);
    }

    public function testMissingDirectoryIsCritical(): void
    {
        $healthCheckResult = $this->evaluate($this->siteRoot . '/does-not-exist');

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_CRITICAL_NOT_DIRECTORY', $healthCheckResult->description);
    }

    public function testFileInsteadOfDirectoryIsCritical(): void
    {
        touch($this->siteRoot . '/a-file.txt');

        $healthCheckResult = $this->evaluate($this->siteRoot . '/a-file.txt');

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_CRITICAL_NOT_DIRECTORY', $healthCheckResult->description);
    }

    public function testValidJoomlaRootIsGood(): void
    {
        $healthCheckResult = $this->evaluate($this->siteRoot, $this->siteRoot);

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_GOOD', $healthCheckResult->description);
    }

    public function testValidJoomlaRootWithoutConfigurationConstantIsGood(): void
    {
        $healthCheckResult = $this->evaluate($this->siteRoot, null);

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testDirectoryWithoutJoomlaFilesIsWarning(): void
    {
        unlink($this->siteRoot . '/libraries/bootstrap.php');

        $healthCheckResult = $this->evaluate($this->siteRoot, $this->siteRoot);

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_WARNING_NOT_JOOMLA_ROOT', $healthCheckResult->description);
    }

    public function testMissingConfigurationInRootIsWarning(): void
    {
        unlink($this->siteRoot . '/configuration.php');

        $healthCheckResult = $this->evaluate($this->siteRoot . '/', $this->siteRoot);

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SITE_ROOT_PATH_WARNING_NOT_JOOMLA_ROOT', $healthCheckResult->description);
    }

    public function testConfigurationOutsideRootIsNotRequired(): void
    {
        unlink($this->siteRoot . '/configuration.php');

        $healthCheckResult = $this->evaluate($this->siteRoot, '/home/example/private');

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    private function evaluate(string $rootPath, ?string $configurationPath = null): HealthCheckResult
    {
        $reflectionMethod = new \ReflectionMethod($this->siteRootPathCheck, 'evaluateRootPath');

        $result = $reflectionMethod->invoke($this->siteRootPathCheck, $rootPath, $configurationPath);
        $this->assertInstanceOf(HealthCheckResult::class, $result);

        return $result;
    }
}
