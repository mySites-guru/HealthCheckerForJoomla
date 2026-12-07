<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Filesystem - Local Directories Health Check
 *
 * This check reads the directories configured in the "FileSystem - Local" plugin
 * (plg_filesystem_local) and verifies that each one exists on the server, and is
 * readable and writable by PHP. These directories are the roots that the Joomla
 * Media Manager (and any field or editor using it) browses and uploads into.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * The plugin builds a local adapter for every configured directory without checking
 * that it exists. After a migration, a restore, or a manual clean-up, a configured
 * folder (for example "files") can be missing, which makes the Media Manager throw
 * errors instead of listing media. A folder PHP cannot write to makes uploads,
 * renames and thumbnail generation fail.
 *
 * RESULT MEANINGS:
 *
 * GOOD: Every configured directory exists and is readable and writable. Also returned
 * when there is nothing to verify: the plugin is not installed, is disabled, or has no
 * directories configured. Those situations are reported by the Media Manager
 * Thumbnails check, so they are not repeated here as a problem.
 *
 * WARNING: Every configured directory exists and is readable, but one or more of them
 * is not writable (browsing works, uploads fail), or a directory cannot be verified
 * because it is outside the open_basedir restriction, or the plugin's parameters
 * cannot be decoded.
 *
 * CRITICAL: One or more configured directories do not exist, or exist but cannot be
 * read by PHP. The Media Manager cannot work with these folders until the folder is
 * created (or its permissions fixed), or it is removed from the plugin's settings.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\System;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class FilesystemLocalDirectoriesCheck extends AbstractHealthCheck
{
    /**
     * First Joomla release whose Local plugin defaults to both "images" and "files".
     *
     * Joomla 5.0 to 5.2 default to "images" only and ship no "files" folder.
     */
    private const FILES_DEFAULT_SINCE = '5.3.0';

    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'system.filesystem_local_directories'
     */
    public function getSlug(): string
    {
        return 'system.filesystem_local_directories';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category slug 'system'
     */
    public function getCategory(): string
    {
        return 'system';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/System/FilesystemLocalDirectoriesCheck.php';
    }

    public function getActionUrl(?HealthStatus $healthStatus = null): ?string
    {
        if ($healthStatus === HealthStatus::Warning || $healthStatus === HealthStatus::Critical) {
            return '/administrator/index.php?option=com_plugins&view=plugins&filter[folder]=filesystem&filter[element]=local';
        }

        return null;
    }

    /**
     * Perform the Filesystem - Local directories health check.
     *
     * Loads the plugin's parameters from #__extensions, resolves each configured
     * directory against JPATH_ROOT (exactly as the plugin does) and checks that it
     * exists, is readable and is writable.
     *
     * @return HealthCheckResult The result of this health check
     */
    protected function performCheck(): HealthCheckResult
    {
        $database = $this->requireDatabase();

        $query = $database->getQuery(true)
            ->select([$database->quoteName('params'), $database->quoteName('enabled')])
            ->from($database->quoteName('#__extensions'))
            ->where($database->quoteName('type') . ' = ' . $database->quote('plugin'))
            ->where($database->quoteName('folder') . ' = ' . $database->quote('filesystem'))
            ->where($database->quoteName('element') . ' = ' . $database->quote('local'));

        $plugin = $database->setQuery($query)
            ->loadObject();

        if ($plugin === null) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_GOOD_2'));
        }

        if ((int) $plugin->enabled === 0) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_GOOD_3'));
        }

        $directories = $this->getConfiguredDirectories(
            (string) $plugin->params,
            \defined('JVERSION') ? JVERSION : self::FILES_DEFAULT_SINCE,
        );

        if ($directories === null) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_WARNING_3'));
        }

        if ($directories === []) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_GOOD_4'));
        }

        $missing = [];
        $unreadable = [];
        $unwritable = [];
        $restricted = [];

        foreach ($directories as $directory) {
            $path = JPATH_ROOT . '/' . $directory;

            if (! $this->isPathAccessibleUnderOpenBasedir($path)) {
                $restricted[] = $directory;

                continue;
            }

            if (! is_dir($path)) {
                $missing[] = $directory;

                continue;
            }

            if (! is_readable($path)) {
                $unreadable[] = $directory;

                continue;
            }

            if (! is_writable($path)) {
                $unwritable[] = $directory;
            }
        }

        if ($missing !== [] || $unreadable !== []) {
            $messages = [];

            if ($missing !== []) {
                $messages[] = Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_CRITICAL',
                    implode(', ', $missing),
                );
            }

            if ($unreadable !== []) {
                $messages[] = Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_CRITICAL_2',
                    implode(', ', $unreadable),
                );
            }

            return $this->critical(implode(' ', $messages));
        }

        if ($unwritable !== [] || $restricted !== []) {
            $messages = [];

            if ($unwritable !== []) {
                $messages[] = Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_WARNING',
                    implode(', ', $unwritable),
                );
            }

            if ($restricted !== []) {
                $messages[] = Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_WARNING_2',
                    implode(', ', $restricted),
                );
            }

            return $this->warning(implode(' ', $messages));
        }

        return $this->good(Text::sprintf(
            'COM_HEALTHCHECKER_CHECK_SYSTEM_FILESYSTEM_LOCAL_DIRECTORIES_GOOD',
            \count($directories),
            implode(', ', $directories),
        ));
    }

    /**
     * Directories Joomla's Local plugin uses when its settings have never been saved.
     *
     * Mirrors the default in plg_filesystem_local's getAdapters(): "images" only before
     * Joomla 5.3.0, "images" and "files" from 5.3.0.
     *
     * @return list<string>
     */
    public static function getDefaultDirectories(string $joomlaVersion): array
    {
        return version_compare($joomlaVersion, self::FILES_DEFAULT_SINCE, '>=') ? ['images', 'files'] : ['images'];
    }

    /**
     * Extract the configured directory names from the plugin's JSON parameters.
     *
     * The plugin stores a subform array under 'directories', each entry holding a
     * 'directory' path relative to the site root. When the settings were never saved
     * the key is absent, null or an empty string and Joomla falls back to its defaults
     * (see getDefaultDirectories()).
     *
     * @param string $params        The raw JSON params column
     * @param string $joomlaVersion The running Joomla version, used to pick the defaults
     *
     * @return list<string>|null Directory names, or null when params cannot be decoded
     */
    private function getConfiguredDirectories(string $params, string $joomlaVersion): ?array
    {
        if (trim($params) === '' || trim($params) === '{}') {
            return self::getDefaultDirectories($joomlaVersion);
        }

        $decoded = json_decode($params, true);

        if (! \is_array($decoded)) {
            return null;
        }

        $entries = $decoded['directories'] ?? null;

        // Registry::get() returns the default for a missing, null or empty-string value.
        if ($entries === null || $entries === '') {
            return self::getDefaultDirectories($joomlaVersion);
        }

        if (\is_string($entries)) {
            $entries = json_decode($entries, true);
        }

        if (! \is_array($entries)) {
            return [];
        }

        $directories = [];

        foreach ($entries as $entry) {
            if (! \is_array($entry)) {
                continue;
            }

            $name = trim((string) ($entry['directory'] ?? ''), " \t\n\r\0\x0B/\\");

            if ($name !== '' && ! \in_array($name, $directories, true)) {
                $directories[] = $name;
            }
        }

        return $directories;
    }
}
