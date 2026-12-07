<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Site Root Path (JPATH_ROOT) Health Check
 *
 * This check verifies that Joomla's JPATH_ROOT constant holds a sane value: a non-empty,
 * absolute path to an existing directory that is not the filesystem root and that
 * actually looks like a Joomla installation.
 *
 * Joomla derives JPATH_ROOT from the location of its own files (includes/defines.php uses
 * the parent of its directory, administrator/includes/defines.php drops the last path
 * segment of JPATH_BASE), not from getcwd(). JPATH_ROOT therefore ends up empty or "/"
 * when Joomla is installed directly in the filesystem root or in the root of a chroot,
 * instead of something like /var/www/example.com/public_html. The fix is to move the
 * site into a subdirectory, or to define the path constants in a custom defines.php.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Almost every filesystem operation in Joomla is built from JPATH_ROOT. When it is
 * wrong, things break in unexpected places: extensions write files to the server root,
 * caches and logs land in the wrong folder, includes fail, and other health checks
 * (Core Directories, Temp Directory) report misleading results.
 *
 * RESULT MEANINGS:
 *
 * GOOD: JPATH_ROOT is an absolute path to an existing directory that contains the
 * expected Joomla files (includes/defines.php, libraries/bootstrap.php and, when the
 * configuration lives in the site root, configuration.php).
 *
 * WARNING: JPATH_ROOT points to a real directory but it is missing one or more of the
 * expected Joomla files, so it may not be the real site root; or open_basedir prevents
 * PHP from inspecting the path (only consulted when the directory probe itself fails).
 *
 * CRITICAL: JPATH_ROOT is empty, is the filesystem root ("/" or a bare drive such as
 * "C:\"), is a relative path, or does not exist / is not a directory. Joomla will
 * misbehave until the site is moved into a subdirectory or the path constants are
 * defined correctly in a custom defines.php.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\System;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class SiteRootPathCheck extends AbstractHealthCheck
{
    /**
     * Files that every Joomla 4/5 site root contains, relative to JPATH_ROOT.
     *
     * @var list<string>
     */
    private const ROOT_MARKER_FILES = ['includes/defines.php', 'libraries/bootstrap.php'];

    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'system.site_root_path'
     */
    public function getSlug(): string
    {
        return 'system.site_root_path';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/System/SiteRootPathCheck.php';
    }

    /**
     * Perform the site root path health check.
     *
     * @return HealthCheckResult Critical if JPATH_ROOT is unusable, Warning if it cannot be
     *                           verified or does not look like a Joomla root, Good otherwise
     */
    protected function performCheck(): HealthCheckResult
    {
        $configurationPath = \defined('JPATH_CONFIGURATION') ? (string) JPATH_CONFIGURATION : null;

        return $this->evaluateRootPath(JPATH_ROOT, $configurationPath);
    }

    /**
     * Evaluate a site root path.
     *
     * Kept separate from performCheck() so it can be exercised with arbitrary values,
     * because JPATH_ROOT is a constant that cannot be changed at runtime.
     *
     * @param string      $rootPath          The value of JPATH_ROOT
     * @param string|null $configurationPath The value of JPATH_CONFIGURATION, if defined
     *
     * @return HealthCheckResult The check result
     */
    private function evaluateRootPath(string $rootPath, ?string $configurationPath): HealthCheckResult
    {
        if (trim($rootPath) === '') {
            return $this->critical(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_CRITICAL_EMPTY'));
        }

        if ($this->isFilesystemRoot($rootPath)) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_CRITICAL_FILESYSTEM_ROOT', $rootPath),
            );
        }

        if (! $this->isAbsolutePath($rootPath)) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_CRITICAL_RELATIVE', $rootPath),
            );
        }

        if (! @is_dir($rootPath)) {
            // Joomla is already running from this path, so only consult open_basedir when the real probe fails.
            if (! $this->isPathAccessibleUnderOpenBasedir($rootPath)) {
                return $this->warning(
                    Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_WARNING_OPEN_BASEDIR', $rootPath),
                );
            }

            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_CRITICAL_NOT_DIRECTORY', $rootPath),
            );
        }

        $missing = [];

        foreach ($this->getMarkerFiles($rootPath, $configurationPath) as $markerFile) {
            if (! is_file($rootPath . '/' . $markerFile)) {
                $missing[] = $markerFile;
            }
        }

        if ($missing !== []) {
            return $this->warning(Text::sprintf(
                'COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_WARNING_NOT_JOOMLA_ROOT',
                $rootPath,
                implode(', ', $missing),
            ));
        }

        return $this->good(Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SITE_ROOT_PATH_GOOD', $rootPath));
    }

    /**
     * Get the files expected in the site root.
     *
     * configuration.php is only expected when JPATH_CONFIGURATION points at the site
     * root, because a custom defines.php may legitimately move it elsewhere.
     *
     * @return list<string>
     */
    private function getMarkerFiles(string $rootPath, ?string $configurationPath): array
    {
        $markers = self::ROOT_MARKER_FILES;

        $configurationInRoot = $configurationPath === null
            || $this->normalisePath($configurationPath) === $this->normalisePath($rootPath);

        if ($configurationInRoot) {
            $markers[] = 'configuration.php';
        }

        return $markers;
    }

    /**
     * Whether the path is the filesystem root, e.g. "/", "\" or a bare drive like "C:\".
     */
    private function isFilesystemRoot(string $path): bool
    {
        $normalised = $this->normalisePath($path);

        return $normalised === '' || preg_match('/^[A-Za-z]:$/', $normalised) === 1;
    }

    /**
     * Whether the path is absolute on Unix ("/...") or Windows ("C:\...", "C:/..." or "\\server\...").
     */
    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\\\')
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;
    }

    /**
     * Trim whitespace and trailing slashes and unify directory separators.
     */
    private function normalisePath(string $path): string
    {
        return rtrim(str_replace('\\', '/', trim($path)), '/');
    }
}
