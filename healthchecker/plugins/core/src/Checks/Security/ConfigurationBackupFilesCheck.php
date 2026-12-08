<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Configuration Backup Files Health Check
 *
 * This check looks in the Joomla site root for old copies of configuration.php,
 * such as configuration.php.bak, configuration.php.old, configuration.php~,
 * configuration.bak, configuration_old.php or editor swap files.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * configuration.php holds the database password, the secret key and the mail and
 * FTP credentials. Joomla's own file is safe because the web server runs it as PHP
 * and returns nothing. A copy with any other extension (.bak, .old, .txt, ~ ...) is
 * usually served as plain text or as a download, so anyone who guesses the name can
 * read every credential with a single request. Copies that still end in .php are
 * not shown as text, but they keep stale credentials on the server and become
 * readable as soon as PHP is not handling the request.
 *
 * RESULT MEANINGS:
 *
 * GOOD: The only configuration file in the site root is configuration.php.
 *
 * WARNING: One or more copies ending in .php were found (e.g. configuration_old.php),
 *          or the site root could not be listed. Delete copies you no longer need.
 *
 * CRITICAL: One or more copies with a non-PHP name were found (e.g.
 *           configuration.php.bak). The web server can return their contents,
 *           including the database password. Delete them now and change the
 *           credentials they contain.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Security;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class ConfigurationBackupFilesCheck extends AbstractHealthCheck
{
    /**
     * Joomla's live configuration file, which is never reported.
     */
    private const LIVE_CONFIGURATION_FILE = 'configuration.php';

    /**
     * Get the unique slug for this health check.
     *
     * @return string The check slug in format 'security.configuration_backup_files'
     */
    public function getSlug(): string
    {
        return 'security.configuration_backup_files';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category slug 'security'
     */
    public function getCategory(): string
    {
        return 'security';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Security/ConfigurationBackupFilesCheck.php';
    }

    /**
     * Perform the configuration backup files check.
     *
     * Lists the site root (not recursively) and collects every file whose name
     * contains "configuration" (case-insensitive) other than configuration.php
     * itself. Each copy is then classed by its extension:
     * - Ends in .php: run by PHP rather than shown, so it does not leak by itself (WARNING)
     * - Anything else: may be served as text or a download, exposing credentials (CRITICAL)
     *
     * @return HealthCheckResult CRITICAL if a readable copy is found, WARNING if only
     *                           .php copies are found or the root cannot be listed,
     *                           GOOD otherwise
     */
    protected function performCheck(): HealthCheckResult
    {
        $entries = is_dir(JPATH_ROOT) ? @scandir(JPATH_ROOT) : false;

        if ($entries === false) {
            return $this->warning(
                Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_BACKUP_FILES_WARNING_UNREADABLE'),
            );
        }

        $exposedFiles = [];
        $phpFiles = [];

        foreach ($entries as $entry) {
            if (! $this->isConfigurationCopy($entry)) {
                continue;
            }

            if (! is_file(JPATH_ROOT . '/' . $entry)) {
                continue;
            }

            if (str_ends_with(strtolower($entry), '.php')) {
                $phpFiles[] = $entry;
            } else {
                $exposedFiles[] = $entry;
            }
        }

        sort($exposedFiles);
        sort($phpFiles);

        if ($exposedFiles !== []) {
            return $this->critical(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_BACKUP_FILES_CRITICAL',
                    implode(', ', array_merge($exposedFiles, $phpFiles)),
                ),
            );
        }

        if ($phpFiles !== []) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_BACKUP_FILES_WARNING',
                    implode(', ', $phpFiles),
                ),
            );
        }

        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_BACKUP_FILES_GOOD'));
    }

    /**
     * Whether a directory entry name looks like a copy of configuration.php.
     *
     * @param string $entry File name inside the site root
     *
     * @return bool True for names containing "configuration" other than configuration.php
     */
    private function isConfigurationCopy(string $entry): bool
    {
        if ($entry === self::LIVE_CONFIGURATION_FILE) {
            return false;
        }

        return str_contains(strtolower($entry), 'configuration');
    }
}
