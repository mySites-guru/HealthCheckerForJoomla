<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\System;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\System\SessionSavePathCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionSavePathCheck::class)]
class SessionSavePathCheckTest extends TestCase
{
    private SessionSavePathCheck $sessionSavePathCheck;

    private CMSApplication $cmsApplication;

    private string $originalSavePath;

    private string $originalSaveHandler;

    protected function setUp(): void
    {
        $this->originalSavePath = (string) session_save_path();
        $this->originalSaveHandler = (string) ini_get('session.save_handler');

        $this->cmsApplication = new CMSApplication();
        Factory::setApplication($this->cmsApplication);

        $this->sessionSavePathCheck = new SessionSavePathCheck();
    }

    protected function tearDown(): void
    {
        session_save_path($this->originalSavePath);
        @ini_set('session.save_handler', $this->originalSaveHandler);
        Factory::setApplication(null);
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('system.session_save_path', $this->sessionSavePathCheck->getSlug());
    }

    public function testGetCategoryReturnsSystem(): void
    {
        $this->assertSame('system', $this->sessionSavePathCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->sessionSavePathCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->sessionSavePathCheck->getTitle();
        $this->assertNotEmpty($title);
    }

    public function testResultHasCorrectStructure(): void
    {
        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame('system.session_save_path', $healthCheckResult->slug);
        $this->assertSame('system', $healthCheckResult->category);
        $this->assertSame('core', $healthCheckResult->provider);
        $this->assertNotEmpty($healthCheckResult->title);
        $this->assertInstanceOf(HealthStatus::class, $healthCheckResult->healthStatus);
    }

    // --- files handler: the filesystem validation still applies ---------------

    public function testFilesHandlerWithWritableDirectoryReturnsGood(): void
    {
        $this->cmsApplication->set('session_handler', 'filesystem');
        session_save_path(sys_get_temp_dir());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SESSION_SAVE_PATH_GOOD', $healthCheckResult->description);
        $this->assertStringNotContainsString('NON_FILE', $healthCheckResult->description);
    }

    public function testDefaultJoomlaHandlerIsTreatedAsFilesystem(): void
    {
        // No session_handler configured: Joomla's default is 'filesystem'
        $missingPath = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid();
        session_save_path($missingPath);

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testFilesHandlerWithMissingDirectoryReturnsCritical(): void
    {
        $this->cmsApplication->set('session_handler', 'filesystem');
        $missingPath = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid();
        session_save_path($missingPath);

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SESSION_SAVE_PATH_CRITICAL', $healthCheckResult->description);
    }

    public function testFilesHandlerWithDsnSavePathStillReturnsCritical(): void
    {
        // A DSN with the files handler is a genuine misconfiguration and must still fail
        $this->cmsApplication->set('session_handler', 'filesystem');
        session_save_path('tcp://127.0.0.1:6380');

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SESSION_SAVE_PATH_CRITICAL', $healthCheckResult->description);
    }

    public function testJoomlaFilesystemPathTakesPrecedenceOverPhpSavePath(): void
    {
        $this->cmsApplication->set('session_handler', 'filesystem');
        $this->cmsApplication->set('session_filesystem_path', sys_get_temp_dir());
        session_save_path(sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testMissingJoomlaFilesystemPathReturnsCritical(): void
    {
        $this->cmsApplication->set('session_handler', 'filesystem');
        $missingPath = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid();
        $this->cmsApplication->set('session_filesystem_path', $missingPath);
        session_save_path(sys_get_temp_dir());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testDepthPrefixedSavePathIsValidatedAsDirectory(): void
    {
        // PHP allows "N;/path" and "N;MODE;/path" for the files handler; without
        // stripping the prefix, "2;/tmp" is not a directory and the check would fail
        $this->cmsApplication->set('session_handler', 'filesystem');
        session_save_path('2;' . sys_get_temp_dir());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testEmptySavePathFallsBackToSystemTempDirectory(): void
    {
        $this->cmsApplication->set('session_handler', 'filesystem');
        session_save_path('');

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    // --- non-file handlers: no directory to validate ---------------------------

    /**
     * @return array<string, array{string}>
     */
    public static function nonFileJoomlaHandlerProvider(): array
    {
        return [
            'redis' => ['redis'],
            'memcached' => ['memcached'],
            'database' => ['database'],
            'apcu' => ['apcu'],
        ];
    }

    #[DataProvider('nonFileJoomlaHandlerProvider')]
    public function testNonFileJoomlaHandlerWithDsnSavePathReturnsGood(string $handler): void
    {
        // The issue 134 scenario: Joomla on Redis, php.ini save_path is a DSN
        $this->cmsApplication->set('session_handler', $handler);
        session_save_path('tcp://127.0.0.1:6380');

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString(
            'SESSION_SAVE_PATH_GOOD_NON_FILE_HANDLER',
            $healthCheckResult->description,
        );
    }

    public function testPhpUserSaveHandlerDoesNotBypassFilesystemValidation(): void
    {
        // Joomla always registers a handler object, so on a real request PHP reports
        // session.save_handler as "user" even for filesystem sessions
        if (@session_set_save_handler(new \SessionHandler(), true) === false || ini_get(
            'session.save_handler',
        ) !== 'user') {
            $this->markTestSkipped('session_set_save_handler() cannot be used in this process.');
        }

        $this->cmsApplication->set('session_handler', 'filesystem');
        session_save_path(sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testNoneHandlerIsTreatedAsFilesystem(): void
    {
        // Joomla maps session_handler "none" to the filesystem handler
        $this->cmsApplication->set('session_handler', 'none');
        session_save_path(sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'hc-missing-' . uniqid());

        $healthCheckResult = $this->sessionSavePathCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testMultipleRunsReturnConsistentResults(): void
    {
        $healthCheckResult = $this->sessionSavePathCheck->run();
        $result2 = $this->sessionSavePathCheck->run();

        $this->assertSame($healthCheckResult->healthStatus, $result2->healthStatus);
        $this->assertSame($healthCheckResult->description, $result2->description);
    }
}
