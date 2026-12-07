<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Mail Function Health Check
 *
 * This check verifies that Joomla's configured email delivery method is available
 * and properly configured. It checks for PHP's mail() function availability, SMTP
 * configuration, or sendmail executable access depending on the configured mailer.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Email is critical for Joomla operations including user registration confirmations,
 * password resets, contact form submissions, order notifications, and administrative
 * alerts. A misconfigured mail system causes silent failures that frustrate users
 * and can result in lost business or security issues.
 *
 * RESULT MEANINGS:
 *
 * GOOD: The configured mail method is available. For mail(), the function exists
 * and is not disabled (on Windows, the php.ini SMTP relay must also name a real host). For SMTP, Joomla is configured to use external SMTP. For
 * sendmail, the configured path is executable.
 *
 * WARNING: For sendmail configuration, the sendmail binary path may not be executable.
 * Verify the path in Global Configuration and ensure proper permissions.
 * On Windows, also returned when PHP mail() is used and the php.ini SMTP host is empty
 * or a loopback default (localhost, 127.0.0.1, ::1): Windows has no local sendmail, so
 * mail() relays through that host and port, which usually has nothing listening.
 * Switching Joomla to SMTP is advised.
 *
 * CRITICAL: Joomla is configured to use PHP mail() but the function is either not
 * available or has been disabled in php.ini. Email sending will fail completely
 * until the configuration is changed or mail() is re-enabled.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\System;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class MailFunctionCheck extends AbstractHealthCheck
{
    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'system.mail_function'
     */
    public function getSlug(): string
    {
        return 'system.mail_function';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/System/MailFunctionCheck.php';
    }

    /**
     * Perform the mail function health check.
     *
     * Validates that Joomla's configured email delivery method is available and
     * properly configured. Checks different configurations:
     * - mail: Verifies PHP mail() function exists and is not disabled
     * - smtp: Confirms SMTP configuration (no additional validation)
     * - sendmail: Checks sendmail binary path is executable
     *
     * @return HealthCheckResult Critical/Warning/Good based on mail configuration validity
     */
    protected function performCheck(): HealthCheckResult
    {
        // Get configured mailer from Joomla config (mail, smtp, or sendmail)
        $config = Factory::getApplication()->get('mailer', 'mail');

        // Check PHP mail() function availability
        if ($config === 'mail') {
            // Verify mail() function exists in PHP
            if (! \function_exists('mail')) {
                return $this->critical(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_CRITICAL'));
            }

            // Check if mail() is disabled in php.ini disable_functions directive
            if (ini_get('disable_functions') && str_contains(ini_get('disable_functions'), 'mail')) {
                return $this->critical(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_CRITICAL_2'));
            }

            // Windows has no local sendmail: mail() relays through the php.ini SMTP host,
            // which defaults to localhost:25 and usually has nothing listening.
            if ($this->getServerEnvironment()->isWindows()) {
                $relay = $this->getServerEnvironment()
                    ->getPhpMailRelay();

                return $relay['configured']
                    ? $this->good(
                        Text::sprintf(
                            'COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_GOOD_WINDOWS',
                            $relay['host'],
                            $relay['port'],
                        ),
                    )
                    : $this->warning(
                        Text::sprintf(
                            'COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_WARNING_WINDOWS',
                            $relay['host'],
                            $relay['port'],
                        ),
                    );
            }

            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_GOOD'));
        }

        // SMTP configuration - no additional checks needed as connection is tested on send
        if ($config === 'smtp') {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_GOOD_2'));
        }

        // Sendmail configuration - verify binary path is executable
        if ($config === 'sendmail') {
            $sendmailPath = Factory::getApplication()->get('sendmail', '/usr/sbin/sendmail');
            if (! $this->isPathAccessibleUnderOpenBasedir($sendmailPath)) {
                return $this->warning(
                    Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_WARNING_OPEN_BASEDIR', $sendmailPath),
                );
            }

            if (! is_executable($sendmailPath)) {
                return $this->warning(
                    Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_WARNING', $sendmailPath),
                );
            }

            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_GOOD_3'));
        }

        // Unknown/custom mailer configuration
        return $this->good(Text::sprintf('COM_HEALTHCHECKER_CHECK_SYSTEM_MAIL_FUNCTION_GOOD_4', $config));
    }
}
