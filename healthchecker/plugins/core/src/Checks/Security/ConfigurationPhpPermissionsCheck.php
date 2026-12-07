<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * configuration.php Permissions Health Check
 *
 * This check verifies that the configuration.php file has secure file permissions.
 * This file contains database credentials, secret keys, and other sensitive
 * configuration data.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * The configuration.php file contains your database password, secret key, SMTP
 * credentials, and FTP passwords. If this file is world-readable or world-writable,
 * other users on shared hosting or attackers exploiting other vulnerabilities could
 * read or modify your credentials.
 *
 * RESULT MEANINGS:
 *
 * GOOD: File permissions are restrictive (e.g., 640 or 600), meaning only the owner
 *       and possibly the web server group can read the file, and it is not writable
 *       by others.
 *
 * WARNING: The file is world-readable (permissions like 644). Other users on the
 *          server may be able to read your credentials. Set permissions to 640 or 600.
 *
 * CRITICAL: The file is world-writable (permissions like 666 or 777). Anyone can
 *           modify your configuration. This is a severe security risk. Fix permissions
 *           immediately. Also returned when configuration.php is missing.
 *
 * WINDOWS:
 * POSIX permission bits do not exist on NTFS. PHP's fileperms() only reflects the
 * read-only attribute there (0444 or 0666), so the bitwise checks above would
 * report meaningless warnings. On Windows the check therefore returns GOOD with
 * guidance to review the file's NTFS ACL (for example with icacls) instead of
 * inspecting permission bits. Reading ACLs would require shelling out, which is
 * commonly disabled on hosting, so it is not attempted.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Security;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class ConfigurationPhpPermissionsCheck extends AbstractHealthCheck
{
    /**
     * Get the unique slug for this health check
     *
     * @return string The check slug in format 'security.configuration_php_permissions'
     */
    public function getSlug(): string
    {
        return 'security.configuration_php_permissions';
    }

    /**
     * Get the category this check belongs to
     *
     * @return string The category slug 'security'
     */
    public function getCategory(): string
    {
        return 'security';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Security/ConfigurationPhpPermissionsCheck.php';
    }

    /**
     * Perform the configuration.php file permissions health check
     *
     * Verifies that the configuration.php file has secure Unix file permissions.
     * This file contains sensitive data including database credentials, secret keys,
     * SMTP passwords, and FTP credentials.
     *
     * Security considerations:
     * - World-writable (0x0002 bit set): Anyone can modify your configuration - CRITICAL
     * - World-readable (0x0004 bit set): Other users can read your credentials - WARNING
     * - Recommended permissions: 640 (owner read/write, group read) or 600 (owner read/write only)
     * - Particularly important on shared hosting where multiple users share the same server
     * - Using bitwise AND to check specific permission bits (POSIX standard)
     *
     * Permission bits (octal):
     * - 0x0001 (1): World execute
     * - 0x0002 (2): World write
     * - 0x0004 (4): World read
     *
     * @return HealthCheckResult Result indicating file permission security level
     */
    protected function performCheck(): HealthCheckResult
    {
        $configPath = JPATH_ROOT . '/configuration.php';

        if (! file_exists($configPath)) {
            return $this->critical(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_PHP_PERMISSIONS_CRITICAL'));
        }

        // NTFS has no POSIX permission bits; fileperms() only mirrors the read-only
        // attribute, so the bitwise checks below would be meaningless on Windows.
        if ($this->getServerEnvironment()->isWindows()) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_PHP_PERMISSIONS_GOOD_WINDOWS'));
        }

        // Get file permissions as integer
        $perms = fileperms($configPath);

        // Extract last 3 digits of octal representation (e.g., "644" from "100644")
        $octalPerms = substr(sprintf('%o', $perms), -3);

        // Check permission bits using bitwise AND
        // 0x0004 = octal 04 = world-read permission (last digit >= 4)
        // 0x0002 = octal 02 = world-write permission (last digit is 2, 3, 6, or 7)
        $worldReadable = ($perms & 0x0004);
        $worldWritable = ($perms & 0x0002);

        // CRITICAL: World-writable allows any user on the server to modify credentials
        if ($worldWritable !== 0) {
            return $this->critical(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_PHP_PERMISSIONS_CRITICAL_2', $octalPerms),
            );
        }

        // WARNING: World-readable allows other users to read credentials (e.g., 644, 664)
        if ($worldReadable !== 0) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_PHP_PERMISSIONS_WARNING',
                    $octalPerms,
                ),
            );
        }

        // GOOD: Restrictive permissions like 600 (owner only) or 640 (owner + group)
        return $this->good(
            Text::sprintf('COM_HEALTHCHECKER_CHECK_SECURITY_CONFIGURATION_PHP_PERMISSIONS_GOOD', $octalPerms),
        );
    }
}
