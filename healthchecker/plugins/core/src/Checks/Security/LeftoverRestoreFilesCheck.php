<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Leftover Restore Files Health Check
 *
 * This check looks in the Joomla site root (not recursively) for files and folders left
 * behind by a site transfer or restoration: Akeeba Kickstart, the installation folder,
 * backup archives and database dumps.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Akeeba Kickstart lets anyone who knows its URL extract any JPA, JPS or ZIP archive
 * and overwrite the site. Before Kickstart 9.0.1 (December 2025) the free version had no
 * password and no filename protection at all, and these files are uploaded by hand and
 * forgotten for years. A leftover installation folder (Joomla or ANGIE) lets anyone
 * re-run the installer, and backup archives and SQL dumps in the web root can simply be
 * downloaded, together with configuration.php and the whole database.
 *
 * RESULT MEANINGS:
 *
 * GOOD: Nothing found in the site root.
 *
 * WARNING: Only lower risk leftovers were found: Kickstart 9.0.1 or later that is
 *          password protected or refuses to run under its current name, Kickstart
 *          language, password or temporary files without the script, or generic
 *          archives (zip, tar, gz, 7z, rar, bak) that are usually backups.
 *
 * CRITICAL: A Kickstart script that can run without a password, an installation
 *           folder, Akeeba backup archives (.jpa, .jps and their parts) or SQL dumps.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Security;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class LeftoverRestoreFilesCheck extends AbstractHealthCheck
{
    /**
     * First Kickstart version with password protection and filename protection in Core.
     */
    private const KICKSTART_PROTECTED_VERSION = '9.0.1';

    /**
     * How many bytes of a PHP file are read to look for the Kickstart signature.
     */
    private const SIGNATURE_BYTES = 16384;

    /**
     * Akeeba archives and their split parts (.j01, .j02, ...) and SQL dumps.
     */
    private const CRITICAL_FILE_PATTERN = '/\.(jpa|jps|j\d{2,}|sql|sql\.gz|sql\.bz2|sql\.zip)$/i';

    /**
     * Generic archives and backup copies that are usually backups.
     */
    private const WARNING_FILE_PATTERN = '/\.(zip|tar|tar\.gz|tgz|gz|bz2|7z|rar|bak)$/i';

    /**
     * Get the unique identifier for this check.
     *
     * @return string The check slug in format 'security.leftover_restore_files'
     */
    public function getSlug(): string
    {
        return 'security.leftover_restore_files';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category identifier 'security'
     */
    public function getCategory(): string
    {
        return 'security';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Security/LeftoverRestoreFilesCheck.php';
    }

    /**
     * Perform the leftover restore files check.
     *
     * @return HealthCheckResult CRITICAL when a dangerous leftover is found, WARNING when only
     *                           lower risk leftovers are found, GOOD otherwise
     */
    protected function performCheck(): HealthCheckResult
    {
        $root = rtrim(JPATH_ROOT, '/\\');
        $entries = @scandir($root);

        if ($entries === false) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_LEFTOVER_RESTORE_FILES_WARNING_2'));
        }

        $critical = [];
        $warning = [];
        $kickstartScripts = [];

        foreach ($entries as $entry) {
            if ($entry === '.') {
                continue;
            }

            if ($entry === '..') {
                continue;
            }

            $path = $root . '/' . $entry;
            $lower = strtolower($entry);

            if (is_dir($path)) {
                if ($lower === 'installation') {
                    $critical[] = $entry . '/';
                } elseif ($lower === 'kicktemp') {
                    $warning[] = $entry . '/';
                }

                continue;
            }

            if (! is_file($path)) {
                continue;
            }

            if (str_ends_with($lower, '.php')) {
                if (str_ends_with($lower, '.json.php')) {
                    // Kickstart password configuration; reported below only when its script is gone.
                    continue;
                }

                if ($this->isKickstartScript($path, $lower)) {
                    $kickstartScripts[] = $entry;
                }

                continue;
            }

            if (str_ends_with($lower, 'kickstart.ini')) {
                // Kickstart translations: kickstart.ini, en-GB.kickstart.ini, ...
                $warning[] = $entry;

                continue;
            }

            if (preg_match(self::CRITICAL_FILE_PATTERN, $entry) === 1) {
                $critical[] = $entry;
            } elseif (preg_match(self::WARNING_FILE_PATTERN, $entry) === 1) {
                $warning[] = $entry;
            }
        }

        foreach ($kickstartScripts as $kickstartScript) {
            if ($this->kickstartRefusesToRun($root, $kickstartScript)) {
                $warning[] = $kickstartScript;
            } else {
                $critical[] = $kickstartScript;
            }
        }

        // Kickstart password files whose script was already removed.
        foreach ($entries as $entry) {
            $lower = strtolower($entry);

            if (! str_ends_with($lower, '.json.php')) {
                continue;
            }

            if (! is_file($root . '/' . $entry)) {
                continue;
            }

            $script = substr($entry, 0, -\strlen('.json.php')) . '.php';

            if (\in_array($script, $kickstartScripts, true)) {
                continue;
            }

            if (str_contains($lower, 'kickstart') || $this->isKickstartPasswordFile($root . '/' . $entry)) {
                $warning[] = $entry;
            }
        }

        sort($critical);
        sort($warning);

        if ($critical !== []) {
            $message = Text::sprintf(
                'COM_HEALTHCHECKER_CHECK_SECURITY_LEFTOVER_RESTORE_FILES_CRITICAL',
                implode(', ', $critical),
            );

            if ($warning !== []) {
                $message .= ' ' . Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_LEFTOVER_RESTORE_FILES_ALSO',
                    implode(', ', $warning),
                );
            }

            return $this->critical($message);
        }

        if ($warning !== []) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_LEFTOVER_RESTORE_FILES_WARNING',
                    implode(', ', $warning),
                ),
            );
        }

        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_LEFTOVER_RESTORE_FILES_GOOD'));
    }

    /**
     * A PHP file is a Kickstart script when it is called kickstart.php or carries the
     * Kickstart signature near its start (this also finds renamed copies).
     */
    private function isKickstartScript(string $path, string $lowerName): bool
    {
        if ($lowerName === 'kickstart.php') {
            return true;
        }

        $head = $this->readHead($path);

        if ($head === '') {
            return false;
        }

        return preg_match('/define\s*\(\s*[\'"]KICKSTART[\'"]\s*,/', $head) === 1
            || stripos($head, 'Akeeba Kickstart') !== false;
    }

    /**
     * Kickstart 9.0.1 and later does not run in a browser when it is password protected,
     * or when it has no password and its filename contains "kickstart", "ks" or "akeeba".
     * Older versions, and scripts whose version cannot be read, are assumed to run.
     */
    private function kickstartRefusesToRun(string $root, string $script): bool
    {
        $version = $this->readKickstartVersion($root . '/' . $script);

        if ($version === null || version_compare($version, self::KICKSTART_PROTECTED_VERSION, '<')) {
            return false;
        }

        $passwordFile = $root . '/' . substr($script, 0, -\strlen('.php')) . '.json.php';

        if (is_file($passwordFile) && $this->isKickstartPasswordFile($passwordFile)) {
            return true;
        }

        $basename = strtolower(substr($script, 0, -\strlen('.php')));

        return str_contains($basename, 'kickstart')
            || str_contains($basename, 'ks')
            || str_contains($basename, 'akeeba');
    }

    private function readKickstartVersion(string $path): ?string
    {
        $head = $this->readHead($path);

        if (preg_match('/define\s*\(\s*[\'"]VERSION[\'"]\s*,\s*[\'"](\d+\.\d+(?:\.\d+)?)/', $head, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Kickstart only reads a password file whose first line is exactly <?php die(); ?>.
     */
    private function isKickstartPasswordFile(string $path): bool
    {
        $head = $this->readHead($path, 256);
        $firstLine = strtok(str_replace("\r\n", "\n", $head), "\n");

        return $firstLine !== false && trim($firstLine) === '<?php die(); ?>';
    }

    /**
     * Read the first bytes of a file, or an empty string when it cannot be read.
     *
     * @param positive-int $bytes
     */
    private function readHead(string $path, int $bytes = self::SIGNATURE_BYTES): string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        $head = fread($handle, $bytes);
        fclose($handle);

        return \is_string($head) ? $head : '';
    }
}
