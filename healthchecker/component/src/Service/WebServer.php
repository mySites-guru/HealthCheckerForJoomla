<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace MySitesGuru\HealthChecker\Component\Administrator\Service;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') || die;

/**
 * Web server software that PHP is running behind.
 *
 * Detected by ServerEnvironment from the SERVER_SOFTWARE server variable and the
 * PHP SAPI. Checks use it to decide which server configuration file applies
 * (.htaccess for Apache and LiteSpeed, web.config for IIS, none for nginx).
 *
 * @since 3.10.0
 */
enum WebServer: string
{
    case Apache = 'apache';

    case LiteSpeed = 'litespeed';

    case Nginx = 'nginx';

    case Iis = 'iis';

    case Caddy = 'caddy';

    case Unknown = 'unknown';

    /**
     * Whether this web server reads per-directory .htaccess files.
     *
     * Unknown servers are treated as reading .htaccess so that checks keep their
     * long-standing Apache behaviour when detection is not possible (for example
     * when a check runs from the CLI).
     *
     * @return bool True for Apache, LiteSpeed and Unknown
     */
    public function readsHtaccess(): bool
    {
        return match ($this) {
            self::Apache, self::LiteSpeed, self::Unknown => true,
            self::Nginx, self::Iis, self::Caddy => false,
        };
    }

    /**
     * Human-readable name for use in check descriptions.
     *
     * Server names are product names and stay untranslated; only Unknown is a
     * translatable phrase.
     *
     * @return string The display name of the web server
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Apache => 'Apache',
            self::LiteSpeed => 'LiteSpeed',
            self::Nginx => 'nginx',
            self::Iis => 'IIS',
            self::Caddy => 'Caddy',
            self::Unknown => Text::_('COM_HEALTHCHECKER_WEBSERVER_UNKNOWN'),
        };
    }
}
