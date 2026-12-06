<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Session Save Path Health Check
 *
 * This check verifies that the session save path exists and is writable when sessions
 * are stored in files. When Joomla uses file-based sessions (the default), PHP stores
 * session data in files within this directory. Without a valid session save path, user
 * logins and sessions will fail.
 *
 * The check first looks at the active session handler. Joomla's own "session_handler"
 * setting is read first, then PHP's session.save_handler. Only the "filesystem" (Joomla)
 * / "files" (PHP) handlers use a directory. Other handlers such as database, Redis,
 * Memcached or APCu store sessions elsewhere, and for those session.save_path holds a
 * connection string (e.g. "tcp://127.0.0.1:6379") rather than a directory, so the
 * filesystem validation does not apply.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Sessions are fundamental to Joomla's operation - they maintain user login state,
 * store form tokens for security, and preserve temporary data between requests. If
 * the session save path is missing or not writable, users cannot log in, forms fail
 * to submit, and the administrator becomes inaccessible.
 *
 * RESULT MEANINGS:
 *
 * GOOD: Either sessions are stored in files and the session save path exists and PHP
 * can write to it, or a non-file session handler (database, Redis, Memcached, etc.)
 * is active, so no session save path directory is needed. The message names the
 * active handler in that case.
 *
 * WARNING: Sessions are stored in files, but the session save path is outside the
 * open_basedir restriction, so it cannot be verified. This is not necessarily a
 * problem if sessions are working correctly.
 *
 * CRITICAL: Sessions are stored in files and either the session save path directory
 * does not exist, or PHP cannot write to it. This will cause immediate session
 * failures - users cannot log in and form submissions will fail. Requires immediate
 * resolution.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\System;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class SessionSavePathCheck extends AbstractHealthCheck
{
    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'system.session_save_path'
     */
    public function getSlug(): string
    {
        return 'system.session_save_path';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/System/SessionSavePathCheck.php';
    }

    /**
     * Perform the session save path health check.
     *
     * Determines the active session handler first. The filesystem validation only runs
     * when sessions are stored in files (Joomla "filesystem" handler and PHP "files"
     * save handler). For any other handler, session.save_path is a connection string or
     * unused, so the check reports Good and names the active handler instead.
     *
     * @return HealthCheckResult Critical if a file-based session path is missing or not
     *                           writable, Warning if it cannot be verified due to
     *                           open_basedir, Good otherwise
     */
    protected function performCheck(): HealthCheckResult
    {
        // Joomla's own session handler takes precedence: with database, Redis, Memcached,
        // APCu etc. Joomla never writes session files, whatever php.ini says.
        $joomlaHandler = (string) Factory::getApplication()->get('session_handler', 'filesystem');

        if ($joomlaHandler !== '' && $joomlaHandler !== 'filesystem') {
            return $this->good(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_GOOD_NON_FILE_HANDLER', $joomlaHandler),
            );
        }

        // PHP's own save handler: for redis, memcached, etc. session.save_path holds a
        // DSN such as "tcp://127.0.0.1:6379", which must not be treated as a directory.
        $phpHandler = (string) ini_get('session.save_handler');

        if ($phpHandler !== '' && $phpHandler !== 'files') {
            return $this->good(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_GOOD_NON_FILE_PHP_HANDLER', $phpHandler),
            );
        }

        $savePath = $this->getFileSessionPath();

        // A URL/DSN (e.g. "tcp://...") can never be a session directory for the files
        // handler. Reject it without calling is_dir(), which warns on unknown wrappers.
        if (str_contains($savePath, '://')) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_CRITICAL', $savePath),
            );
        }

        // Check if path is accessible under open_basedir restrictions
        if (! $this->isPathAccessibleUnderOpenBasedir($savePath)) {
            return $this->warning(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_WARNING_OPEN_BASEDIR', $savePath),
            );
        }

        // Verify directory exists on filesystem
        if (! is_dir($savePath)) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_CRITICAL', $savePath),
            );
        }

        // Verify PHP has write permissions to store session files
        if (! is_writable($savePath)) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_CRITICAL_2', $savePath),
            );
        }

        return $this->good(Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_SESSION_SAVE_PATH_GOOD', $savePath));
    }

    /**
     * Resolve the directory that file-based sessions are written to.
     *
     * Uses Joomla's "session_filesystem_path" setting when set, otherwise PHP's
     * session.save_path, falling back to the system temp directory when that is empty
     * (PHP's own default). The optional "N;" / "N;MODE;" prefix PHP allows for the
     * files handler is stripped so only the directory is validated.
     *
     * @return string The session directory to validate
     */
    private function getFileSessionPath(): string
    {
        $savePath = (string) Factory::getApplication()->get('session_filesystem_path', '');

        if ($savePath === '') {
            $savePath = (string) session_save_path();
        }

        // "N;/path" or "N;MODE;/path": the directory is the last segment
        if (str_contains($savePath, ';')) {
            $segments = explode(';', $savePath);
            $savePath = end($segments);
        }

        // If no save path is configured, PHP falls back to the system temp directory
        if (in_array($savePath, ['', '0'], true)) {
            return sys_get_temp_dir();
        }

        return $savePath;
    }
}
