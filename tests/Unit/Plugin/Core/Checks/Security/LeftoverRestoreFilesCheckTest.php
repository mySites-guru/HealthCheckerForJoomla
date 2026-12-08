<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Security;

use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Security\LeftoverRestoreFilesCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LeftoverRestoreFilesCheck::class)]
class LeftoverRestoreFilesCheckTest extends TestCase
{
    private const KICKSTART_8 = "<?php\n/**\n * Akeeba Kickstart\n */\ndefine('KICKSTART', 1);\n"
        . "if (!defined('VERSION'))\n{\n\tdefine('VERSION', '8.0.6');\n}\n";

    private const KICKSTART_9 = "<?php\n/**\n * Akeeba Kickstart\n */\ndefine('KICKSTART', 1);\n"
        . "if (!defined('VERSION'))\n{\n\tdefine('VERSION', '9.1.0');\n}\n";

    private const PASSWORD_FILE = "<?php die(); ?>\n{\"password\": \"\$2y\$10\$abcdefghijklmnopqrstuv\"}\n";

    private LeftoverRestoreFilesCheck $leftoverRestoreFilesCheck;

    /**
     * @var list<string>
     */
    private array $created = [];

    protected function setUp(): void
    {
        $this->leftoverRestoreFilesCheck = new LeftoverRestoreFilesCheck();

        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->created) as $path) {
            if (is_dir($path)) {
                @rmdir($path);
            } elseif (file_exists($path)) {
                @unlink($path);
            }
        }

        $this->created = [];
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('security.leftover_restore_files', $this->leftoverRestoreFilesCheck->getSlug());
    }

    public function testGetCategoryReturnsSecurity(): void
    {
        $this->assertSame('security', $this->leftoverRestoreFilesCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->leftoverRestoreFilesCheck->getProvider());
    }

    public function testGetDocsUrlPointsToSource(): void
    {
        $this->assertStringEndsWith(
            'Checks/Security/LeftoverRestoreFilesCheck.php',
            $this->leftoverRestoreFilesCheck->getDocsUrl(),
        );
    }

    public function testRunReturnsGoodWhenNothingIsFound(): void
    {
        $this->createFile('index.php', "<?php\ndefine('_JEXEC', 1);\n");
        $this->createFile('robots.txt', "User-agent: *\n");

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('LEFTOVER_RESTORE_FILES_GOOD', $healthCheckResult->description);
    }

    public function testOldKickstartIsCritical(): void
    {
        $this->createFile('kickstart.php', self::KICKSTART_8);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('LEFTOVER_RESTORE_FILES_CRITICAL', $healthCheckResult->description);
    }

    public function testOldKickstartWithPasswordFileIsStillCritical(): void
    {
        // Versions before 9.0.1 ignore the password file.
        $this->createFile('kickstart.php', self::KICKSTART_8);
        $this->createFile('kickstart.json.php', self::PASSWORD_FILE);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testKickstartWithoutReadableContentIsCriticalByName(): void
    {
        $this->createFile('kickstart.php', '');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRenamedKickstartIsFoundBySignature(): void
    {
        $this->createFile('restore-site.php', self::KICKSTART_8);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRenamedModernKickstartWithoutPasswordIsCritical(): void
    {
        // 9.0.1+ runs without a password when its name has no "kickstart", "ks" or "akeeba".
        $this->createFile('restore-site.php', self::KICKSTART_9);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testModernKickstartWithPasswordIsWarning(): void
    {
        $this->createFile('restore-site.php', self::KICKSTART_9);
        $this->createFile('restore-site.json.php', self::PASSWORD_FILE);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('LEFTOVER_RESTORE_FILES_WARNING', $healthCheckResult->description);
    }

    public function testModernKickstartWithInvalidPasswordFileIsCritical(): void
    {
        // Kickstart ignores a password file without the exact die() first line.
        $this->createFile('restore-site.php', self::KICKSTART_9);
        $this->createFile('restore-site.json.php', "{\"password\": \"secret\"}\n");

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testModernKickstartNamedKickstartIsWarning(): void
    {
        // 9.0.1+ refuses to run without a password under a name containing "kickstart".
        $this->createFile('kickstart.php', self::KICKSTART_9);

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testInstallationFolderIsCritical(): void
    {
        $this->createDirectory('installation');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function criticalFileProvider(): array
    {
        return [
            'jpa archive' => ['site-20240101.jpa'],
            'jps archive' => ['site.jps'],
            'jpa part' => ['site.j01'],
            'sql dump' => ['database.sql'],
            'gzipped sql dump' => ['database.sql.gz'],
            'upper case extension' => ['SITE.JPA'],
        ];
    }

    #[DataProvider('criticalFileProvider')]
    public function testBackupArchivesAndDumpsAreCritical(string $filename): void
    {
        $this->createFile($filename, 'data');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function warningFileProvider(): array
    {
        return [
            'zip archive' => ['site-backup.zip'],
            'tar.gz archive' => ['site.tar.gz'],
            'bak copy' => ['htaccess.bak'],
            'kickstart language file' => ['en-GB.kickstart.ini'],
            'orphan kickstart password file' => ['kickstart.json.php'],
        ];
    }

    #[DataProvider('warningFileProvider')]
    public function testLowerRiskLeftoversAreWarning(string $filename): void
    {
        $this->createFile($filename, $filename === 'kickstart.json.php' ? self::PASSWORD_FILE : 'data');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testKicktempFolderIsWarning(): void
    {
        $this->createDirectory('kicktemp');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testCriticalResultAlsoListsWarnings(): void
    {
        $this->createFile('kickstart.php', self::KICKSTART_8);
        $this->createFile('en-GB.kickstart.ini', 'data');

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('LEFTOVER_RESTORE_FILES_ALSO', $healthCheckResult->description);
    }

    public function testRegularPhpFilesAreIgnored(): void
    {
        $this->createFile('custom-script.php', "<?php\necho 'hello';\n");

        $healthCheckResult = $this->leftoverRestoreFilesCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    private function createFile(string $name, string $content): void
    {
        $path = JPATH_ROOT . '/' . $name;
        file_put_contents($path, $content);
        $this->created[] = $path;
    }

    private function createDirectory(string $name): void
    {
        $path = JPATH_ROOT . '/' . $name;

        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        $this->created[] = $path;
    }
}
