<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Security;

use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Security\ConfigurationBackupFilesCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConfigurationBackupFilesCheck::class)]
class ConfigurationBackupFilesCheckTest extends TestCase
{
    private ConfigurationBackupFilesCheck $configurationBackupFilesCheck;

    /**
     * Files and directories created by a test, removed again in tearDown().
     *
     * @var list<string>
     */
    private array $createdPaths = [];

    protected function setUp(): void
    {
        $this->configurationBackupFilesCheck = new ConfigurationBackupFilesCheck();

        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }

        $this->removeConfigurationCopies();
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdPaths) as $path) {
            if (is_dir($path)) {
                rmdir($path);
            } elseif (file_exists($path)) {
                unlink($path);
            }
        }

        $this->createdPaths = [];
        $this->removeConfigurationCopies();
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('security.configuration_backup_files', $this->configurationBackupFilesCheck->getSlug());
    }

    public function testGetCategoryReturnsSecurity(): void
    {
        $this->assertSame('security', $this->configurationBackupFilesCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->configurationBackupFilesCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->configurationBackupFilesCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testGetDocsUrlPointsToCheckSource(): void
    {
        $this->assertStringEndsWith(
            'ConfigurationBackupFilesCheck.php',
            $this->configurationBackupFilesCheck->getDocsUrl(),
        );
    }

    public function testRunReturnsGoodWhenNoCopiesExist(): void
    {
        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('CONFIGURATION_BACKUP_FILES_GOOD', $healthCheckResult->description);
    }

    public function testRunIgnoresLiveConfigurationPhp(): void
    {
        $this->createFile('configuration.php');

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunIgnoresDirectoriesNamedLikeConfiguration(): void
    {
        $path = JPATH_ROOT . '/configuration_backup';
        mkdir($path);
        $this->createdPaths[] = $path;

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunIgnoresUnrelatedFiles(): void
    {
        $this->createFile('config.json');
        $this->createFile('index.php');
        $this->createFile('htaccess.txt');

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function exposedCopyProvider(): array
    {
        return [
            'configuration.php.bak' => ['configuration.php.bak'],
            'configuration.php.old' => ['configuration.php.old'],
            'configuration.php.orig' => ['configuration.php.orig'],
            'configuration.php.save' => ['configuration.php.save'],
            'configuration.php.txt' => ['configuration.php.txt'],
            'configuration.php~' => ['configuration.php~'],
            'configuration.bak' => ['configuration.bak'],
            'configuration.txt' => ['configuration.txt'],
            'configuration.php-dist' => ['configuration.php-dist'],
            'configuration.php.2026-12-07' => ['configuration.php.2026-12-07'],
            '.configuration.php.swp' => ['.configuration.php.swp'],
            'Configuration.PHP.BAK' => ['Configuration.PHP.BAK'],
            'old_configuration.zip' => ['old_configuration.zip'],
        ];
    }

    #[DataProvider('exposedCopyProvider')]
    public function testNonPhpCopyReturnsCritical(string $filename): void
    {
        $this->createFile($filename);

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('CONFIGURATION_BACKUP_FILES_CRITICAL', $healthCheckResult->description);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function phpCopyProvider(): array
    {
        return [
            'configuration_old.php' => ['configuration_old.php'],
            'configuration.bak.php' => ['configuration.bak.php'],
            'configuration.php.php' => ['configuration.php.php'],
            'old-configuration.php' => ['old-configuration.php'],
            'Configuration.PHP' => ['Configuration.PHP'],
        ];
    }

    #[DataProvider('phpCopyProvider')]
    public function testPhpCopyReturnsWarning(string $filename): void
    {
        $this->createFile($filename);

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('CONFIGURATION_BACKUP_FILES_WARNING', $healthCheckResult->description);
    }

    public function testCriticalWinsWhenBothKindsExist(): void
    {
        $this->createFile('configuration.php');
        $this->createFile('configuration_old.php');
        $this->createFile('configuration.php.bak');

        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunResultContainsSlug(): void
    {
        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame('security.configuration_backup_files', $healthCheckResult->slug);
    }

    public function testRunResultHasProvider(): void
    {
        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame('core', $healthCheckResult->provider);
    }

    public function testRunResultHasCategory(): void
    {
        $healthCheckResult = $this->configurationBackupFilesCheck->run();

        $this->assertSame('security', $healthCheckResult->category);
    }

    private function createFile(string $filename): void
    {
        $path = JPATH_ROOT . '/' . $filename;
        file_put_contents($path, "<?php\nclass JConfig {}\n");
        $this->createdPaths[] = $path;
    }

    /**
     * Remove any configuration copies left in the shared test root by other tests,
     * so that every test starts from a known state.
     */
    private function removeConfigurationCopies(): void
    {
        $entries = scandir(JPATH_ROOT);

        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            $path = JPATH_ROOT . '/' . $entry;

            if (
                $entry !== 'configuration.php'
                && str_contains(strtolower($entry), 'configuration')
                && is_file($path)
            ) {
                unlink($path);
            }
        }
    }
}
