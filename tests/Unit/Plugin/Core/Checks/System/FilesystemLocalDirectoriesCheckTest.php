<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\System;

use HealthChecker\Tests\Utilities\MockDatabaseFactory;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\System\FilesystemLocalDirectoriesCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FilesystemLocalDirectoriesCheck::class)]
class FilesystemLocalDirectoriesCheckTest extends TestCase
{
    private FilesystemLocalDirectoriesCheck $filesystemLocalDirectoriesCheck;

    /**
     * Directories created under JPATH_ROOT by a test, removed in tearDown.
     *
     * @var list<string>
     */
    private array $createdDirectories = [];

    private string $originalOpenBasedir = '';

    protected function setUp(): void
    {
        $this->filesystemLocalDirectoriesCheck = new FilesystemLocalDirectoriesCheck();
        $this->originalOpenBasedir = (string) ini_get('open_basedir');
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdDirectories) as $createdDirectory) {
            if (is_dir($createdDirectory)) {
                @chmod($createdDirectory, 0777);
                @rmdir($createdDirectory);
            }
        }

        $this->createdDirectories = [];
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame(
            'system.filesystem_local_directories',
            $this->filesystemLocalDirectoriesCheck->getSlug(),
        );
    }

    public function testGetCategoryReturnsSystem(): void
    {
        $this->assertSame('system', $this->filesystemLocalDirectoriesCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->filesystemLocalDirectoriesCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->filesystemLocalDirectoriesCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testGetDocsUrlPointsToSourceFile(): void
    {
        $this->assertStringContainsString(
            'FilesystemLocalDirectoriesCheck.php',
            $this->filesystemLocalDirectoriesCheck->getDocsUrl(),
        );
    }

    public function testActionUrlOnlyForProblems(): void
    {
        $this->assertNull($this->filesystemLocalDirectoriesCheck->getActionUrl(HealthStatus::Good));
        $this->assertStringContainsString(
            'filter[element]=local',
            (string) $this->filesystemLocalDirectoriesCheck->getActionUrl(HealthStatus::Critical),
        );
        $this->assertNotNull($this->filesystemLocalDirectoriesCheck->getActionUrl(HealthStatus::Warning));
    }

    public function testRunWithoutDatabaseReturnsWarning(): void
    {
        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('check_error', strtolower($healthCheckResult->description));
    }

    public function testRunWithPluginNotInstalledReturnsGood(): void
    {
        $this->filesystemLocalDirectoriesCheck->setDatabase(MockDatabaseFactory::createWithObject(null));

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_GOOD_2', $healthCheckResult->description);
    }

    public function testRunWithPluginDisabledReturnsGood(): void
    {
        $this->useDirectories(['does-not-exist-' . uniqid()], enabled: 0);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_GOOD_3', $healthCheckResult->description);
    }

    public function testRunWithEmptyDirectoryListReturnsGood(): void
    {
        $this->useParams(json_encode([
            'directories' => [],
        ]));

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_GOOD_4', $healthCheckResult->description);
    }

    public function testRunWithOnlyBlankDirectoryNamesReturnsGood(): void
    {
        $this->useDirectories(['', '   ']);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_GOOD_4', $healthCheckResult->description);
    }

    public function testRunWithInvalidParamsReturnsWarning(): void
    {
        $this->useParams('{not valid json');

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_WARNING_3', $healthCheckResult->description);
    }

    public function testRunWithAllDirectoriesPresentAndWritableReturnsGood(): void
    {
        $first = $this->createDirectory('hc-fs-a-' . uniqid());
        $second = $this->createDirectory('hc-fs-b-' . uniqid());
        $this->useDirectories([$first, $second]);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_GOOD', $healthCheckResult->description);
        $this->assertStringNotContainsString('GOOD_', $healthCheckResult->description);
    }

    public function testRunWithNestedDirectoryPresentReturnsGood(): void
    {
        $parent = $this->createDirectory('hc-fs-parent-' . uniqid());
        $nested = $this->createDirectory($parent . '/nested');
        $this->useDirectories(['/' . $nested . '/']);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithMissingDirectoryReturnsCritical(): void
    {
        $present = $this->createDirectory('hc-fs-present-' . uniqid());
        $this->useDirectories([$present, 'hc-fs-missing-' . uniqid()]);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_CRITICAL', $healthCheckResult->description);
    }

    public function testRunWithDirectoryPathPointingAtFileReturnsCritical(): void
    {
        $fileName = 'hc-fs-file-' . uniqid();
        file_put_contents(JPATH_ROOT . '/' . $fileName, 'x');

        try {
            $this->useDirectories([$fileName]);

            $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

            $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        } finally {
            @unlink(JPATH_ROOT . '/' . $fileName);
        }
    }

    public function testRunWithUnwritableDirectoryReturnsWarning(): void
    {
        if (\PHP_OS_FAMILY === 'Windows' || (\function_exists('posix_getuid') && posix_getuid() === 0)) {
            $this->markTestSkipped('Directory permissions cannot be restricted on Windows or as root.');
        }

        $readOnly = $this->createDirectory('hc-fs-readonly-' . uniqid());
        chmod(JPATH_ROOT . '/' . $readOnly, 0555);
        $this->useDirectories([$readOnly]);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_WARNING', $healthCheckResult->description);
    }

    public function testRunWithUnreadableDirectoryReturnsCritical(): void
    {
        if (\PHP_OS_FAMILY === 'Windows' || (\function_exists('posix_getuid') && posix_getuid() === 0)) {
            $this->markTestSkipped('Directory permissions cannot be restricted on Windows or as root.');
        }

        $unreadable = $this->createDirectory('hc-fs-unreadable-' . uniqid());
        chmod(JPATH_ROOT . '/' . $unreadable, 0333);
        $this->useDirectories([$unreadable]);

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_CRITICAL_2', $healthCheckResult->description);
    }

    public function testRunWithDirectoryOutsideOpenBasedirReturnsWarning(): void
    {
        if ($this->originalOpenBasedir !== '') {
            $this->markTestSkipped('open_basedir is already set in this environment.');
        }

        // Restrict to a path that does not contain JPATH_ROOT. open_basedir can only be
        // tightened at runtime, so this runs in its own process.
        $allowed = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-fs-elsewhere-' . uniqid();
        mkdir($allowed);

        try {
            $result = $this->runInRestrictedProcess($allowed);
        } finally {
            @rmdir($allowed);
        }

        if ($result === null) {
            $this->markTestSkipped('Unable to run a separate PHP process.');
        }

        $this->assertSame('warning', $result['status']);
        $this->assertStringContainsString('FILESYSTEM_LOCAL_DIRECTORIES_WARNING_2', $result['description']);
    }

    public function testRunWithMissingDirectoriesKeyChecksJoomlaDefaults(): void
    {
        // Other params saved but no "directories" key: Joomla falls back to its defaults.
        foreach (FilesystemLocalDirectoriesCheck::getDefaultDirectories($this->joomlaVersion()) as $default) {
            $this->createDirectory($default);
        }

        $this->useParams(json_encode([
            'other' => 1,
        ]));

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithNullDirectoriesParamUsesDefaultsLikeRegistry(): void
    {
        // Registry::get() returns the default for null, so this must not mean "no folders configured".
        $this->useParams(json_encode([
            'directories' => null,
        ]));

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertStringNotContainsString('GOOD_4', $healthCheckResult->description);
    }

    public function testDefaultDirectoriesDependOnJoomlaVersion(): void
    {
        $this->assertSame(['images'], FilesystemLocalDirectoriesCheck::getDefaultDirectories('5.2.6'));
        $this->assertSame(['images', 'files'], FilesystemLocalDirectoriesCheck::getDefaultDirectories('5.3.0'));
        $this->assertSame(['images', 'files'], FilesystemLocalDirectoriesCheck::getDefaultDirectories('6.0.0'));
    }

    public function testRunWithDirectoriesStoredAsJsonStringIsDecoded(): void
    {
        $present = $this->createDirectory('hc-fs-string-' . uniqid());
        $this->useParams(json_encode([
            'directories' => json_encode([[
                'directory' => $present,
            ]]),
        ]));

        $healthCheckResult = $this->filesystemLocalDirectoriesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    private function joomlaVersion(): string
    {
        return \defined('JVERSION') ? JVERSION : '5.3.0';
    }

    /**
     * @param list<string> $directories
     */
    private function useDirectories(array $directories, int $enabled = 1): void
    {
        $entries = [];

        foreach ($directories as $index => $directory) {
            $entries['directories' . $index] = [
                'directory' => $directory,
                'thumbs' => 0,
            ];
        }

        $this->useParams(json_encode([
            'directories' => $entries,
        ]), $enabled);
    }

    private function useParams(string|false $params, int $enabled = 1): void
    {
        $plugin = (object) [
            'enabled' => $enabled,
            'params' => (string) $params,
        ];

        $this->filesystemLocalDirectoriesCheck->setDatabase(MockDatabaseFactory::createWithObject($plugin));
    }

    private function createDirectory(string $relative): string
    {
        $path = JPATH_ROOT . '/' . $relative;

        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        $this->createdDirectories[] = $path;

        return $relative;
    }

    /**
     * Run the check in a child PHP process with open_basedir set.
     *
     * @return array{status: string, description: string}|null
     */
    private function runInRestrictedProcess(string $allowedPath): ?array
    {
        $root = \dirname(__DIR__, 6);
        $script = <<<'PHP'
            <?php
            define('JPATH_ROOT', $argv[2]);
            require $argv[1] . '/tests/bootstrap.php';
            ini_set('open_basedir', $argv[3] . PATH_SEPARATOR . $argv[1]);
            $check = new MySitesGuru\HealthChecker\Plugin\Core\Checks\System\FilesystemLocalDirectoriesCheck();
            $check->setDatabase(HealthChecker\Tests\Utilities\MockDatabaseFactory::createWithObject((object) [
                'enabled' => 1,
                'params' => json_encode(['directories' => [['directory' => 'images']]]),
            ]));
            $result = $check->run();
            echo json_encode(['status' => $result->healthStatus->value, 'description' => $result->description]);
            PHP;

        $scriptFile = tempnam(sys_get_temp_dir(), 'hcfs');

        if ($scriptFile === false) {
            return null;
        }

        file_put_contents($scriptFile, $script);

        $command = escapeshellarg(\PHP_BINARY) . ' ' . escapeshellarg($scriptFile) . ' '
            . escapeshellarg($root) . ' ' . escapeshellarg(JPATH_ROOT) . ' ' . escapeshellarg($allowedPath);

        $output = shell_exec($command);
        @unlink($scriptFile);

        if (! \is_string($output)) {
            return null;
        }

        $decoded = json_decode(trim($output), true);

        if (! \is_array($decoded) || ! isset($decoded['status'], $decoded['description'])) {
            return null;
        }

        return [
            'status' => (string) $decoded['status'],
            'description' => (string) $decoded['description'],
        ];
    }
}
